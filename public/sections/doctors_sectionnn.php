<?php
// Doctors Section - Database Driven
$doctors_content = [];

foreach ($section['content'] as $content_item) {
    $doctors_content[$content_item['identifier']] = $content_item;
}

// Helper function to get content safely
function getDoctorsContent($key, $default = '') {
    global $section;
    if (isset($section['content'])) {
        foreach ($section['content'] as $content_item) {
            if ($content_item['identifier'] === $key) {
                return $content_item['content'];
            }
        }
    }
    return $default;
}
?>

<div class="doctors-section py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <div class="section-title">
                    <h2><?php echo getDoctorsContent('doctors_title', 'Our Expert Doctors'); ?></h2>
                    <p><?php echo getDoctorsContent('doctors_description', 'Meet our team of experienced healthcare professionals.'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="row">
            <?php 
            // Get doctors dynamically from database
            $doctors = [];
            if (isset($section['content'])) {
                foreach ($section['content'] as $content_item) {
                    $key = $content_item['identifier'];
                    if (preg_match('/doctor(\d+)_name/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['name'] = $content_item['content'];
                    } elseif (preg_match('/doctor(\d+)_specialization/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['specialization'] = $content_item['content'];
                    } elseif (preg_match('/doctor(\d+)_image/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['image'] = $content_item['content'];
                    } elseif (preg_match('/doctor(\d+)_description/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['description'] = $content_item['content'];
                    } elseif (preg_match('/doctor(\d+)_experience/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['experience'] = $content_item['content'];
                    } elseif (preg_match('/doctor(\d+)_salutation/', $key, $matches)) {
                        $doctor_num = $matches[1];
                        if (!isset($doctors[$doctor_num])) $doctors[$doctor_num] = [];
                        $doctors[$doctor_num]['salutation'] = $content_item['content'];
                    }
                }
            }
            
            ksort($doctors);
            if (!empty($doctors)):
                foreach ($doctors as $index => $doctor):
                    if (!empty($doctor['name'])):
            ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="doctor-card h-100">
                    <div class="doctor-image">
                        <?php 
                        $image_path = !empty($doctor['image']) ? $doctor['image'] : '';
                        $assets_base = defined('ROOT_PATH') ? ROOT_PATH . '/public/assets/' : $_SERVER['DOCUMENT_ROOT'] . '/public/assets/';
                        $full_path = $assets_base . $image_path;
                        $image_exists = !empty($image_path) && file_exists($full_path);
                        $initials = strtoupper(substr($doctor['name'], 0, 1) . (strpos($doctor['name'], ' ') !== false ? substr($doctor['name'], strpos($doctor['name'], ' ') + 1, 1) : ''));
                        ?>
                        
                        <?php if ($image_exists): ?>
                            <img src="<?php echo asset($doctor['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($doctor['salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($doctor['name']); ?>"
                                 class="img-fluid">
                        <?php else: ?>
                            <div class="doctor-placeholder d-flex align-items-center justify-content-center text-white" 
                                 style="height: 300px; background: linear-gradient(135deg, #23458b, #1a3269); font-size: 4rem; font-weight: bold;">
                                <?php echo $initials; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="doctor-content">
                        <h4><?php echo htmlspecialchars($doctor['salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($doctor['name']); ?></h4>
                        <?php if (!empty($doctor['specialization'])): ?>
                        <p class="doctor-specialization text-primary">
                            <?php echo htmlspecialchars($doctor['specialization']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($doctor['experience'])): ?>
                        <p class="doctor-experience">
                            <i class="fas fa-calendar-alt"></i> 
                            <?php echo htmlspecialchars($doctor['experience']); ?> Years Experience
                        </p>
                        <?php endif; ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if (!empty($doctor['description'])): ?>
                        <p class="doctor-description">
                            <?php echo htmlspecialchars($doctor['description']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="doctor-actions">
                            <a href="<?php echo url('find-doctors'); ?>" class="btn btn-primary btn-sm">
                                Book Appointment
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php 
                endforeach;
            else:
                // Default doctors if none in database
                $default_doctors = [
                    ['name' => 'John Smith', 'specialization' => 'General Medicine', 'experience' => '10'],
                    ['name' => 'Sarah Johnson', 'specialization' => 'Cardiology', 'experience' => '15'],
                    ['name' => 'Michael Brown', 'specialization' => 'Surgery', 'experience' => '12']
                ];
                
                foreach ($default_doctors as $doctor):
            ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="doctor-card h-100">
                    <div class="doctor-content">
                        <h4><?php echo htmlspecialchars($doctor['salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($doctor['name']); ?></h4>
                        <p class="doctor-specialization text-primary">
                            <?php echo htmlspecialchars($doctor['specialization']); ?>
                        </p>
                        <p class="doctor-experience">
                            <i class="fas fa-calendar-alt"></i> 
                            <?php echo htmlspecialchars($doctor['experience']); ?> Years Experience
                        </p>
                        <div class="doctor-actions">
                            <a href="<?php echo url('find-doctors'); ?>" class="btn btn-primary btn-sm">
                                Book Appointment
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php 
                endforeach;
            endif; ?>
        </div>
    </div>
</div>