<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$account = null;
$notice = false;
if ($identity !== null && isset($_COOKIE[SESSION_COOKIE])) {
    openSession();
    $account = $_SESSION['account'] ?? null;
    $notice = isset($_SESSION['login_failed']);
    unset($_SESSION['login_failed']);
    session_write_close();
}

$projects = [
    ['Solaris ID', 'Identity', 'One account for connected Solaris services, powered by Keycloak.', null, 'identity'],
    ['Cerberus', 'Discord', 'Server moderation, ticketing and event logging for Discord communities.', null, 'discord'],
    ['SolarLink', 'Profiles', 'A customizable home for the links, profiles and channels you share.', 'https://link.solaristechsvcs.com/', 'link'],
    ['SolarisBugs', 'Issue tracking', 'Organize bug reports and follow project issues from submission to resolution.', 'https://bugs.solaristechsvcs.com/', 'bugs'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Solaris Tech Service LLC builds web platforms, identity services and tools for online communities.">
  <title>Solaris Tech Service LLC</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap nav">
    <a class="brand" href="./"><i aria-hidden="true"></i><span>Solaris <small>Tech Service LLC</small></span></a>
    <nav aria-label="Main navigation">
      <a href="#platforms">Platforms</a><a href="#about">About</a>
      <?php if ($account): ?>
        <form method="post" action="identity.php?action=logout">
          <input type="hidden" name="csrf" value="<?= e($account['csrf']) ?>">
          <button class="button outline" type="submit">Sign out</button>
        </form>
      <?php elseif ($identity !== null): ?>
        <a class="button outline" href="identity.php?action=login">Solaris ID <span aria-hidden="true">↗</span></a>
      <?php else: ?>
        <a class="button outline" href="#identity">Solaris ID <span aria-hidden="true">↘</span></a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main id="main">
  <?php if ($account || $notice): ?>
    <div class="wrap"><p class="notice" role="status"><?php if ($account): ?>Signed in with Solaris ID as <?= e($account['name']) ?>.<?php else: ?>Solaris ID sign-in could not be completed. Please try again.<?php endif; ?></p></div>
  <?php endif; ?>
  <section class="hero">
    <div class="wrap hero-inner">
      <div class="hero-copy">
        <p class="label">Solaris Tech Service LLC</p>
        <h1>Tools for a more<br><em>connected web.</em></h1>
        <p class="intro">We build web platforms, identity services and software for the people who run online communities.</p>
        <a class="button primary" href="#platforms">Explore our platforms <span aria-hidden="true">↘</span></a>
      </div>
      <div class="solar-art" aria-hidden="true"><div class="orbit orbit-a"></div><div class="orbit orbit-b"></div><div class="planet"></div><i></i><b></b></div>
    </div>
  </section>
  <section class="wrap platforms" id="platforms" aria-labelledby="platforms-title">
    <p class="label">The Solaris portfolio</p>
    <h2 id="platforms-title">Our platforms</h2>
    <div class="cards">
      <?php foreach ($projects as [$name, $category, $description, $url, $style]): ?>
        <article class="card"<?= $style === 'identity' ? ' id="identity"' : '' ?>>
          <div class="card-top"><span class="mark <?= e($style) ?>" aria-hidden="true"></span><small><?= e($category) ?></small></div>
          <h3><?= e($name) ?></h3>
          <p><?= e($description) ?></p>
          <?php if ($url): ?>
            <a href="<?= e($url) ?>">Visit <?= e($name) ?> <span aria-hidden="true">↗</span></a>
          <?php elseif ($style === 'identity' && $identity !== null && !$account): ?>
            <a href="identity.php?action=login">Sign in with Solaris ID <span aria-hidden="true">↗</span></a>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="wrap about" id="about">
    <div><p class="label">About us</p><h2>Built under one roof.</h2></div>
    <p>Solaris Tech Service LLC develops its own web and community software. Our projects help people manage Discord servers, publish a single home for their links and keep track of the work behind their software.</p>
  </section>
</main>
<footer class="wrap footer"><a class="brand" href="./"><i aria-hidden="true"></i><span>Solaris <small>Tech Service LLC</small></span></a><p>© <?= date('Y') ?> Solaris Tech Service LLC</p></footer>
</body>
</html>
