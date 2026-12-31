<?php
declare(strict_types=1);

$stmt = $pdo->query(
    'SELECT slug, url FROM redirects
     WHERE is_active = 1 AND deleted_at IS NULL
     ORDER BY created_at DESC'
);
$redirects = $stmt->fetchAll();
$featuredRedirect = $redirects[0] ?? null;
$featuredHost = $featuredRedirect !== null
    ? parse_url((string)$featuredRedirect['url'], PHP_URL_HOST)
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nesma Applications library</title>
<link rel="stylesheet" href="/assets/style.css?v=4">
</head>
<body>
<header>
    <h1 class="landing-brand"><a href="/"><img class="header-logo" src="/assets/nesma.png" alt="" width="75" height="34"><span>Nesma Applications library</span></a></h1>
    <nav>
        <a href="/login" class="btn secondary">Admin sign in</a>
    </nav>
</header>

<main class="landing-main">
    <section class="landing-hero">
        <div class="landing-hero-copy">
            <p class="landing-eyebrow"><span aria-hidden="true"></span> YOUR SHORTCUT STATION</p>
            <h2>Good links.<br><em>Zero detours.</em></h2>
            <p class="landing-intro">The places you need, gathered in one little launchpad. Pick a shortcut and you’re on your way.</p>
            <div class="landing-hero-actions">
                <a class="landing-explore" href="#available-links">
                    Explore shortcuts
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <span class="landing-count">
                    <span class="landing-count-mark" aria-hidden="true"></span>
                    <?php echo count($redirects); ?> live <?php echo count($redirects) === 1 ? 'shortcut' : 'shortcuts'; ?>
                </span>
            </div>
        </div>
        <div class="landing-art" aria-hidden="true">
            <div class="landing-art-orbit landing-art-orbit-one"></div>
            <div class="landing-art-orbit landing-art-orbit-two"></div>
            <span class="landing-art-star landing-art-star-one">✳</span>
            <span class="landing-art-star landing-art-star-two">✦</span>
            <div class="landing-art-card">
                <div class="landing-art-card-top">
                    <span class="landing-art-kicker">QUICK ACCESS</span>
                    <span class="landing-art-live"><i></i> LIVE</span>
                </div>
                <div class="landing-art-route">
                    <span class="landing-art-link-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M10 13a5 5 0 0 0 7.07 0l3-3A5 5 0 0 0 13 2.93l-1.72 1.72m2.72 6.35a5 5 0 0 0-7.07 0l-3 3A5 5 0 0 0 11 21.07l1.72-1.72" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="landing-art-destination">
                        <strong><?php echo $featuredRedirect !== null ? '/' . h((string)$featuredRedirect['slug']) : 'Your next stop'; ?></strong>
                        <span><?php echo is_string($featuredHost) ? h($featuredHost) : 'A shortcut away'; ?></span>
                    </span>
                    <span class="landing-art-open">↗</span>
                </div>
                <div class="landing-art-footer">
                    <span>ONE CLICK</span><span class="landing-art-footer-line"></span><span>NEW TAB</span>
                </div>
            </div>
            <span class="landing-art-caption">LESS SEARCHING, MORE DOING</span>
        </div>
    </section>

    <section class="landing-directory" id="available-links" aria-labelledby="directory-title">
        <div class="landing-section-heading">
            <div>
                <p class="landing-section-kicker">THE LINEUP</p>
                <h2 id="directory-title">Where to?</h2>
                <p>Choose a shortcut. Your destination opens in a new tab.</p>
            </div>
            <span class="landing-section-count"><?php echo count($redirects); ?> <?php echo count($redirects) === 1 ? 'destination' : 'destinations'; ?></span>
        </div>

        <?php if ($redirects): ?>
            <div class="landing-grid">
                <?php foreach ($redirects as $redirect): ?>
                    <?php
                    $destinationHost = parse_url((string)$redirect['url'], PHP_URL_HOST);
                    $destinationLabel = is_string($destinationHost) ? $destinationHost : 'Open destination';
                    ?>
                    <a class="landing-link-card"
                       href="/<?php echo rawurlencode((string)$redirect['slug']); ?>"
                       target="_blank" rel="noopener noreferrer">
                        <span class="landing-link-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                <path d="M13 5h6v6m0-6-9 9m5-2v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <span class="landing-link-copy">
                            <strong>/<?php echo h((string)$redirect['slug']); ?></strong>
                            <span><?php echo h($destinationLabel); ?></span>
                        </span>
                        <span class="landing-link-arrow" aria-hidden="true">↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="landing-empty">
                <span class="landing-empty-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M10 13a5 5 0 0 0 7.07 0l3-3A5 5 0 0 0 13 2.93l-1.72 1.72m2.72 6.35a5 5 0 0 0-7.07 0l-3 3A5 5 0 0 0 11 21.07l1.72-1.72" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <h3>No links available yet</h3>
                <p>There are no active shortcuts to show right now.</p>
            </div>
        <?php endif; ?>
    </section>

    <section class="landing-support" aria-labelledby="support-title">
        <div class="landing-support-copy">
            <span class="landing-support-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                    <path d="M4 6.5 12 13l8-6.5M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <div>
                <p class="landing-support-kicker">NEED A HAND?</p>
                <h2 id="support-title">Missing a shortcut?</h2>
                <p>Request a new redirect link from the service desk. Your email app will open with a ready-to-send request.</p>
            </div>
        </div>
        <a class="landing-support-button" href="mailto:servicedesk@nesma-injazat.com?subject=Request%20a%20new%20redirect%20link&amp;body=Hello%20Support%2C%0D%0A%0D%0AI%27d%20like%20to%20request%20a%20new%20redirect%20link.%0D%0A%0D%0ARequested%20short%20link%3A%0D%0ADestination%20URL%3A%0D%0AReason%3A%0D%0A%0D%0AThank%20you.">
            Email the service desk
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </section>
</main>
</body>
</html>
