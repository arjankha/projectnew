<?php
/**
 * Booking Progress Stepper Component
 * Mobile-first simple progress indicator
 */

$current_step = $current_step ?? 1;
$steps = [
    1 => ['icon' => 'fa-calendar-check', 'label' => 'Slot'],
    2 => ['icon' => 'fa-user-edit', 'label' => 'Details'],
    3 => ['icon' => 'fa-credit-card', 'label' => 'Payment'],
    4 => ['icon' => 'fa-check-circle', 'label' => 'Done'],
];
?>

<div class="progress-stepper">
    <?php foreach ($steps as $num => $step): 
        $state = $num < $current_step ? 'done' : ($num == $current_step ? 'current' : 'pending');
    ?>
    <div class="step <?php echo $state; ?>">
        <div class="step-dot">
            <?php if ($state === 'done'): ?>
                <i class="fas fa-check"></i>
            <?php else: ?>
                <?php echo $num; ?>
            <?php endif; ?>
        </div>
        <span class="step-text"><?php echo $step['label']; ?></span>
    </div>
    <?php if ($num < 4): ?>
    <div class="step-connector <?php echo $num < $current_step ? 'done' : ''; ?>"></div>
    <?php endif; ?>
    <?php endforeach; ?>
</div>

<style>
.progress-stepper {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    padding: 16px 12px;
    border-radius: 12px;
    margin-top: 0;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    flex-wrap: nowrap;
    gap: 0;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

.step-dot {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
    background: #e9ecef;
    color: #6c757d;
    transition: all 0.3s;
}

.step.done .step-dot {
    background: var(--db-primary, #23458b);
    color: #fff;
}

.step.current .step-dot {
    background: var(--db-secondary, #ca2027);
    color: #fff;
    box-shadow: 0 0 0 3px rgba(202, 32, 39, 0.2);
}

.step-text {
    font-size: 11px;
    font-weight: 500;
    color: #6c757d;
    text-align: center;
}

.step.done .step-text { color: var(--db-primary, #23458b); font-weight: 600; }
.step.current .step-text { color: var(--db-secondary, #ca2027); font-weight: 700; }

.step-connector {
    width: 30px;
    height: 3px;
    background: #e9ecef;
    margin: 0 4px;
    margin-bottom: 20px;
    border-radius: 2px;
    flex-shrink: 1;
    min-width: 15px;
}

.step-connector.done {
    background: var(--db-primary, #23458b);
}

@media (min-width: 576px) {
    .progress-stepper { padding: 20px 24px; gap: 0; }
    .step-dot { width: 44px; height: 44px; font-size: 16px; }
    .step-text { font-size: 13px; }
    .step-connector { width: 50px; margin: 0 8px; margin-bottom: 24px; }
}

@media (min-width: 768px) {
    .step-connector { width: 80px; }
}
</style>
