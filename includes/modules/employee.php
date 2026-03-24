<?php
/**
 * Employee Management Functions
 */

function generateEmployeeID() {
    return generateUniqueId('EMP', 'employees', 'employee_id', 3);
}

function getAllEmployees($filters = []) {
    requirePermission('employees.view');
    
    $sql = "
        SELECT e.*, d.name as department_name 
        FROM employees e 
        JOIN departments d ON e.department_id = d.id
        WHERE 1=1
    ";
    $params = [];
    
    if (!empty($filters['department_id'])) {
        $sql .= " AND e.department_id = ?";
        $params[] = $filters['department_id'];
    }
    
    if (!empty($filters['status'])) {
        $sql .= " AND e.status = ?";
        $params[] = $filters['status'];
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)";
        $searchTerm = '%' . $filters['search'] . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY e.created_at DESC";
    
    return fetchAll($sql, $params);
}

function getEmployeeById($id) {
    requirePermission('employees.view');
    
    $sql = "
        SELECT e.*, d.name as department_name 
        FROM employees e 
        JOIN departments d ON e.department_id = d.id
        WHERE e.id = ?
    ";
    
    return fetchOne($sql, [$id]);
}

function createEmployee($data) {
    requirePermission('employees.create');
    
    try {
        $pdo = getDatabaseConnection();
        if (!$pdo) return ['success' => false, 'message' => 'Database connection failed'];
        
        $pdo->beginTransaction();
        
        $employeeId = generateEmployeeID();
        
        $sql = "
            INSERT INTO employees (
                employee_id, first_name, last_name, middle_name, email, phone,
                date_of_birth, gender, address, city, state, postal_code,
                department_id, position, employment_type, hire_date, salary,
                license_number, specialization, years_of_experience, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $result = executeQuery($sql, [
            $employeeId,
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?? null,
            $data['email'],
            $data['phone'] ?? null,
            $data['date_of_birth'],
            $data['gender'],
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            $data['postal_code'] ?? null,
            $data['department_id'],
            $data['position'],
            $data['employment_type'] ?? 'Full-time',
            $data['hire_date'],
            $data['salary'] ?? null,
            $data['license_number'] ?? null,
            $data['specialization'] ?? null,
            $data['years_of_experience'] ?? 0,
            $_SESSION['user_id']
        ]);
        
        if (!$result) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Failed to create employee'];
        }
        
        $newEmployeeId = getLastInsertId();
        
        $pdo->commit();
        return [
            'success' => true, 
            'message' => 'Employee created successfully',
            'employee_id' => $employeeId,
            'id' => $newEmployeeId
        ];
        
    } catch (Exception $e) {
        if (isset($pdo)) $pdo->rollBack();
        error_log("Error creating employee: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function updateEmployee($id, $data) {
    requirePermission('employees.edit');
    
    try {
        $sql = "
            UPDATE employees SET
                first_name = ?, last_name = ?, middle_name = ?, email = ?, phone = ?,
                date_of_birth = ?, gender = ?, address = ?, city = ?, state = ?, postal_code = ?,
                department_id = ?, position = ?, employment_type = ?, salary = ?,
                license_number = ?, specialization = ?, years_of_experience = ?,
                updated_at = NOW()
            WHERE id = ?
        ";
        
        $result = executeQuery($sql, [
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?? null,
            $data['email'],
            $data['phone'] ?? null,
            $data['date_of_birth'],
            $data['gender'],
            $data['address'] ?? null,
            $data['city'] ?? null,
            $data['state'] ?? null,
            $data['postal_code'] ?? null,
            $data['department_id'],
            $data['position'],
            $data['employment_type'],
            $data['salary'] ?? null,
            $data['license_number'] ?? null,
            $data['specialization'] ?? null,
            $data['years_of_experience'] ?? 0,
            $id
        ]);
        
        return $result ? 
            ['success' => true, 'message' => 'Employee updated successfully'] :
            ['success' => false, 'message' => 'Failed to update employee'];
        
    } catch (Exception $e) {
        error_log("Error updating employee: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function deleteEmployee($id) {
    requirePermission('employees.delete');
    
    try {
        // Soft delete - change status to terminated
        $sql = "UPDATE employees SET status = 'Terminated', updated_at = NOW() WHERE id = ?";
        $result = executeQuery($sql, [$id]);
        
        return $result ? 
            ['success' => true, 'message' => 'Employee terminated successfully'] :
            ['success' => false, 'message' => 'Failed to terminate employee'];
        
    } catch (Exception $e) {
        error_log("Error deleting employee: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

function createEmployeeUser($employeeId, $userData) {
    requirePermission('users.create');
    
    try {
        $pdo = getDatabaseConnection();
        if (!$pdo) return ['success' => false, 'message' => 'Database connection failed'];
        
        $pdo->beginTransaction();
        
        $hashedPassword = hashPassword($userData['password']);
        
        $sql = "
            INSERT INTO users (employee_id, username, email, password, is_active, created_by)
            VALUES (?, ?, ?, ?, 1, ?)
        ";
        
        $result = executeQuery($sql, [
            $employeeId,
            $userData['username'],
            $userData['email'],
            $hashedPassword,
            $_SESSION['user_id']
        ]);
        
        if (!$result) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Failed to create user account'];
        }
        
        $newUserId = getLastInsertId();
        
        // Assign role if specified
        if (!empty($userData['role_id'])) {
            $roleSql = "
                INSERT INTO user_roles (user_id, role_id, assigned_by)
                VALUES (?, ?, ?)
            ";
            
            executeQuery($roleSql, [
                $newUserId,
                $userData['role_id'],
                $_SESSION['user_id']
            ]);
        }
        
        $pdo->commit();
        return ['success' => true, 'message' => 'User account created successfully'];
        
    } catch (Exception $e) {
        if (isset($pdo)) $pdo->rollBack();
        error_log("Error creating user: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>