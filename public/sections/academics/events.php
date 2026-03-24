<?php
/**
 * Events Section
 * Upcoming academic events and announcements
 */

$events = $events ?? [
    ['date' => ['day' => '15', 'month' => 'JAN'], 'title' => 'Medical Conference 2025', 'desc' => 'Annual medical symposium featuring guest speakers from renowned institutions.', 'location' => 'Main Auditorium'],
    ['date' => ['day' => '20', 'month' => 'JAN'], 'title' => 'Clinical Skills Workshop', 'desc' => 'Hands-on training session for 3rd year students on clinical examination techniques.', 'location' => 'Simulation Center'],
    ['date' => ['day' => '28', 'month' => 'JAN'], 'title' => 'Research Presentation Day', 'desc' => 'Students present their research projects to faculty and peers.', 'location' => 'Conference Hall'],
    ['date' => ['day' => '05', 'month' => 'FEB'], 'title' => 'Career Guidance Seminar', 'desc' => 'Alumni share experiences on residency applications and career paths.', 'location' => 'Lecture Hall A']
];
?>

<section class="acad-events" id="events">
    <div class="container">
        <div class="acad-section-title">
            <h2>Upcoming Events</h2>
            <p>Stay updated with our academic calendar and upcoming activities.</p>
        </div>
        
        <div class="acad-events-list">
            <?php foreach ($events as $event): ?>
            <div class="acad-event-item">
                <div class="acad-event-date">
                    <span class="acad-event-day"><?php echo htmlspecialchars($event['date']['day']); ?></span>
                    <span class="acad-event-month"><?php echo htmlspecialchars($event['date']['month']); ?></span>
                </div>
                <div class="acad-event-content">
                    <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                    <p><?php echo htmlspecialchars($event['desc']); ?></p>
                    <span class="acad-event-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['location']); ?></span>
                </div>
                <a href="#" class="acad-event-btn">Details</a>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="acad-events-footer">
            <a href="#" class="acad-view-all">View All Events <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>
