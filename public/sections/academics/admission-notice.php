<?php
/**
 * Admission Notice Banner - Sticky top bar
 * Shows urgent admission notices, deadlines, and announcements
 */

$admission_open = getAcademicsContent('academics_admission_open', 'yes') === 'yes';
$admission_deadline = getAcademicsContent('academics_admission_deadline', '');
$notice_text = getAcademicsContent('academics_notice_text', '');

// Get current academic year
$current_year = date('Y');
$next_year = $current_year + 1;
$academic_year = $current_year . '-' . substr($next_year, 2);

// Get theme colors
$theme = getThemeColors();
$notice_primary = $theme['primary_color'] ?? '#1b3062';
?>

<?php if ($admission_open): ?>
<div class="acad-notice-bar" id="admissionNoticeBar">
    <div class="container">
        <div class="acad-notice-content">
            <div class="acad-notice-left">
                <span class="acad-notice-badge">
                    <i class="fas fa-bullhorn"></i> Admissions Open
                </span>
                <span class="acad-notice-text">
                    <?php if (!empty($notice_text)): ?>
                        <?php echo htmlspecialchars($notice_text); ?>
                    <?php else: ?>
                        <?php
                        // Try to get program names from DB for the notice
                        $program_names_list = '';
                        try {
                            $pdo_an = getDatabaseConnection();
                            $stmt = $pdo_an->query("SELECT name FROM academic_programs WHERE status = 'active' AND is_active = 1 ORDER BY name ASC LIMIT 5");
                            $programs_list = $stmt->fetchAll(PDO::FETCH_COLUMN);
                            if (!empty($programs_list)) {
                                $program_names_list = implode(', ', $programs_list);
                            }
                        } catch (Exception $e) {}
                        ?>
                        Admissions for Academic Session <?php echo $academic_year; ?> are now open<?php echo $program_names_list ? ' for ' . htmlspecialchars($program_names_list) : ''; ?>.
                    <?php endif; ?>
                </span>
                <?php if (!empty($admission_deadline)): ?>
                <span class="acad-notice-deadline">
                    <i class="fas fa-calendar-alt"></i> Deadline: <strong><?php echo htmlspecialchars($admission_deadline); ?></strong>
                </span>
                <?php endif; ?>
            </div>
            <div class="acad-notice-right">
                <a href="<?php echo asset('pages/admissions.php'); ?>" class="acad-notice-btn">Apply Now <i class="fas fa-arrow-right"></i></a>
                <button class="acad-notice-close" onclick="document.getElementById('admissionNoticeBar').style.display='none'" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.acad-notice-bar {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 50%, #991b1b 100%);
    color: white;
    padding: 10px 0;
    position: relative;
    z-index: 1001;
    animation: noticeSlideDown 0.5s ease-out, noticeSlideUp 0.5s ease-in 5s forwards;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
}

@keyframes noticeSlideDown {
    from { transform: translateY(-100%); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes noticeSlideUp {
    from { transform: translateY(0); opacity: 1; max-height: 200px; padding: 10px 0; }
    to { transform: translateY(-100%); opacity: 0; max-height: 0; padding: 0; }
}

.acad-notice-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.acad-notice-left {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    flex: 1;
}

.acad-notice-badge {
    background: rgba(255,255,255,0.2);
    padding: 4px 14px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.85rem;
    white-space: nowrap;
    animation: noticePulse 2s ease-in-out infinite;
}

@keyframes noticePulse {
    0%, 100% { background: rgba(255,255,255,0.2); }
    50% { background: rgba(255,255,255,0.35); }
}

.acad-notice-badge i {
    margin-right: 5px;
}

.acad-notice-text {
    font-size: 0.9rem;
    line-height: 1.4;
}

.acad-notice-deadline {
    background: rgba(0,0,0,0.2);
    padding: 3px 12px;
    border-radius: 50px;
    font-size: 0.8rem;
    white-space: nowrap;
}

.acad-notice-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.acad-notice-btn {
    background: white;
    color: #dc2626;
    padding: 6px 20px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.acad-notice-btn:hover {
    background: #fef2f2;
    transform: scale(1.05);
    color: #b91c1c;
}

.acad-notice-close {
    background: rgba(255,255,255,0.15);
    border: none;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.acad-notice-close:hover {
    background: rgba(255,255,255,0.3);
}

@media (max-width: 768px) {
    .acad-notice-bar {
        padding: 8px 0;
    }
    .acad-notice-content {
        flex-direction: column;
        text-align: center;
        gap: 8px;
    }
    .acad-notice-left {
        flex-direction: column;
        gap: 6px;
    }
    .acad-notice-right {
        width: 100%;
        justify-content: center;
    }
    .acad-notice-btn {
        display: inline-block;
        width: auto;
        padding: 5px 16px;
        font-size: 0.78rem;
        text-align: center;
        border-radius: 50px;
    }
    .acad-notice-close {
        position: absolute;
        top: 6px;
        right: 8px;
    }
}

@media (max-width: 576px) {
    .acad-notice-bar {
        padding: 6px 0;
    }
    .acad-notice-badge {
        font-size: 0.72rem;
        padding: 3px 8px;
    }
    .acad-notice-text {
        font-size: 0.78rem;
    }
    .acad-notice-deadline {
        font-size: 0.7rem;
    }
    .acad-notice-btn {
        padding: 4px 12px;
        font-size: 0.72rem;
    }
}
</style>
<script>
setTimeout(function() {
    var bar = document.getElementById('admissionNoticeBar');
    if (bar) { bar.addEventListener('animationend', function(e) { if (e.animationName === 'noticeSlideUp') bar.remove(); }); }
}, 0);
</script>
<?php endif; ?>
