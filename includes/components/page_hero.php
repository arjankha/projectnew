<?php
/**
 * Reusable Hero/Breadcrumb Component
 * Use this in all page templates for consistent hero sections
 * 
 * Usage:
 * renderPageHero([
 *     'title' => 'Page Title',
 *     'badge' => 'Badge Text',
 *     'badge_icon' => 'fas fa-hospital',
 *     'cover_image' => 'path/to/image.jpg',
 *     'breadcrumb' => [
 *         ['title' => 'Home', 'url' => '/', 'icon' => 'fas fa-home'],
 *         ['title' => 'Parent', 'url' => '/parent'],
 *         ['title' => 'Current Page'] // No url = active/current
 *     ]
 * ]);
 */

function renderPageHero($options = []) {
    $title = $options['title'] ?? 'Page Title';
    $badge = $options['badge'] ?? null;
    $badge_icon = $options['badge_icon'] ?? 'fas fa-file-alt';
    $cover_image = $options['cover_image'] ?? null;
    $breadcrumb = $options['breadcrumb'] ?? [];
    
    // Build background style
    $bg_style = '';
    if (!empty($cover_image)) {
        $image_url = function_exists('asset') ? asset($cover_image) : $cover_image;
        $bg_style = "style=\"background-image: url('{$image_url}');\"";
    }
?>
<!-- Hero Section - Parallax Overlay -->
<section class="hero-parallax" <?php echo $bg_style; ?>>
    <div class="container">
        <div class="hero-content text-center">
            <?php if ($badge): ?>
            <span class="hero-badge-pill"><i class="<?php echo htmlspecialchars($badge_icon); ?> me-2"></i><?php echo htmlspecialchars($badge); ?></span>
            <?php endif; ?>
            
            <h1 class="hero-title"><?php echo htmlspecialchars($title); ?></h1>
            
            <?php if (!empty($breadcrumb)): ?>
            <nav aria-label="breadcrumb" class="hero-breadcrumb">
                <ol class="breadcrumb justify-content-center">
                    <?php foreach ($breadcrumb as $index => $item): ?>
                    <?php $is_last = ($index === count($breadcrumb) - 1); ?>
                    <?php if ($is_last || empty($item['url'])): ?>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($item['title']); ?></li>
                    <?php else: ?>
                    <li class="breadcrumb-item">
                        <a href="<?php echo function_exists('url') ? url($item['url']) : $item['url']; ?>">
                            <?php if (!empty($item['icon'])): ?><i class="<?php echo $item['icon']; ?>"></i> <?php endif; ?>
                            <?php echo htmlspecialchars($item['title']); ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php
}
