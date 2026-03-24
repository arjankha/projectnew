<?php
/**
 * Department Icon Mappings
 * Returns Font Awesome icon class based on department name
 */

function getDepartmentIcon($departmentName) {
    $departmentName = strtolower(trim($departmentName));
    
    $iconMap = [
        // Cardiology & Heart
        'cardiology' => 'bi-heart-pulse',
        'cardiac' => 'bi-heart-pulse',
        'heart' => 'bi-heart-pulse',
        
        // Neurology & Brain
        'neurology' => 'bi-brain',
        'neuro' => 'bi-brain',
        'neurological' => 'bi-brain',
        
        // Orthopedics & Bones
        'orthopedics' => 'bi-bone',
        'orthopaedics' => 'bi-bone',
        'orthopaedic surgery' => 'bi-bone',
        'ortho' => 'bi-bone',
        'bone' => 'bi-bone',
        
        // Pediatrics & Children
        'pediatrics' => 'bi-person-hearts',
        'paediatrics' => 'bi-person-hearts',
        'paediatric surgery' => 'bi-person-hearts',
        'child' => 'bi-person-hearts',
        'children' => 'bi-person-hearts',
        
        // Gynecology & Obstetrics
        'gynecology' => 'bi-gender-female',
        'gynaecology' => 'bi-gender-female',
        'obstetrics' => 'bi-gender-female',
        'maternity' => 'bi-gender-female',
        'women' => 'bi-gender-female',
        
        // Emergency & Trauma
        'emergency' => 'bi-plus-circle-fill',
        'er' => 'bi-plus-circle-fill',
        'trauma' => 'bi-plus-circle-fill',
        'casualty' => 'bi-plus-circle-fill',
        
        // Surgery
        'surgery' => 'bi-scissors',
        'surgical' => 'bi-scissors',
        'general surgery' => 'bi-scissors',
        'gi surgery' => 'bi-scissors',
        'plastic surgery' => 'bi-scissors',
        
        // Ophthalmology & Eyes
        'ophthalmology' => 'bi-eye',
        'eye' => 'bi-eye',
        'vision' => 'bi-eye',
        
        // ENT
        'ent' => 'bi-ear',
        'ear' => 'bi-ear',
        'nose' => 'bi-ear',
        'throat' => 'bi-ear',
        'otolaryngology' => 'bi-ear',
        'hns' => 'bi-ear',
        
        // Dermatology & Skin
        'dermatology' => 'bi-hand-index',
        'skin' => 'bi-hand-index',
        
        // Dentistry
        'dental' => 'bi-emoji-smile',
        'dentistry' => 'bi-emoji-smile',
        'orthodontics' => 'bi-emoji-smile',
        
        // Radiology & Imaging
        'radiology' => 'bi-x-diamond',
        'imaging' => 'bi-x-diamond',
        'x-ray' => 'bi-x-diamond',
        'nuclear medicine' => 'bi-radioactive',
        
        // Pathology & Lab
        'pathology' => 'bi-eyedropper',
        'laboratory' => 'bi-eyedropper',
        'lab' => 'bi-eyedropper',
        'biochemistry' => 'bi-eyedropper',
        'microbiology' => 'bi-virus',
        'haematology' => 'bi-droplet-fill',
        'hematology' => 'bi-droplet-fill',
        'transfusion medicine' => 'bi-droplet-fill',
        
        // Anesthesiology
        'anesthesiology' => 'bi-moisture',
        'anaesthesiology' => 'bi-moisture',
        'anesthesia' => 'bi-moisture',
        'anaethesiology' => 'bi-moisture',
        
        // Psychiatry & Mental Health
        'psychiatry' => 'bi-chat-heart',
        'psychology' => 'bi-chat-heart',
        'mental health' => 'bi-chat-heart',
        
        // Oncology & Cancer
        'oncology' => 'bi-shield-plus',
        'surgical oncology' => 'bi-shield-plus',
        'cancer' => 'bi-shield-plus',
        
        // Urology
        'urology' => 'bi-droplet-half',
        
        // Gastroenterology
        'gastroenterology' => 'bi-stomach',
        'gastro' => 'bi-stomach',
        
        // Pulmonology & Respiratory
        'pulmonology' => 'bi-lungs',
        'respiratory' => 'bi-lungs',
        'chest' => 'bi-lungs',
        
        // Nephrology & Kidney
        'nephrology' => 'bi-kidney',
        'kidney' => 'bi-kidney',
        
        // Endocrinology
        'endocrinology' => 'bi-activity',
        'diabetes' => 'bi-activity',
        
        // Internal Medicine
        'internal medicine' => 'bi-clipboard2-pulse',
        'general medicine' => 'bi-clipboard2-pulse',
        
        // Pain Management
        'pain management' => 'bi-bandaid',
        'pain' => 'bi-bandaid',
        
        // Nutrition & Dietetics
        'nutrition' => 'bi-apple',
        'dietetics' => 'bi-apple',
        'diet' => 'bi-apple',
        
        // Rheumatology
        'rheumatology' => 'bi-hand-index-thumb',
        
        // ICU & Critical Care
        'icu' => 'bi-heart-pulse-fill',
        'intensive care' => 'bi-heart-pulse-fill',
        'critical care' => 'bi-heart-pulse-fill',
        
        // Pharmacy
        'pharmacy' => 'bi-capsule-pill',
        'pharmacology' => 'bi-capsule-pill',
        
        // Physiotherapy
        'physiotherapy' => 'bi-person-walking',
        'physical therapy' => 'bi-person-walking',
        
        // Administration & Others
        'administration' => 'bi-building',
        'billing' => 'bi-receipt',
        'reception' => 'bi-door-open',
        'housekeeping' => 'bi-house',
        'maintenance' => 'bi-tools',
        'security' => 'bi-shield-check',
        'biomedical' => 'bi-gear',
    ];
    
    // Check for exact match first
    if (isset($iconMap[$departmentName])) {
        return $iconMap[$departmentName];
    }
    
    // Check for partial match
    foreach ($iconMap as $key => $icon) {
        if (strpos($departmentName, $key) !== false) {
            return $icon;
        }
    }
    
    // Default icon
    return 'bi-hospital';
}
