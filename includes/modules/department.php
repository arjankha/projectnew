<?php
/**
 * Department Management Functions
 */

function getAllDepartments() {
    try {
        $sql = "SELECT * FROM departments WHERE is_active = 1 ORDER BY name";
        return fetchAll($sql);
    } catch (Exception $e) {
        error_log("Error getting departments: " . $e->getMessage());
        return [];
    }
}

function getDepartmentById($id) {
    $sql = "SELECT * FROM departments WHERE id = ?";
    return fetchOne($sql, [$id]);
}

function createDepartment($data) {
    requirePermission('departments.create');
    
    try {
        $sql = "
            INSERT INTO departments (dept_code, name, description, head_employee_id, budget)
            VALUES (?, ?, ?, ?, ?)
        ";
        
        $result = executeQuery($sql, [
            $data['dept_code'],
            $data['name'],
            $data['description'] ?? null,
            $data['head_employee_id'] ?? null,
            $data['budget'] ?? 0
        ]);
        
        return $result ? 
            ['success' => true, 'message' => 'Department created successfully'] :
            ['success' => false, 'message' => 'Failed to create department'];
        
    } catch (Exception $e) {
        error_log("Error creating department: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}
?>