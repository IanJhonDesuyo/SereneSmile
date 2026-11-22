<?php
declare(strict_types=1);
if (!function_exists('url')) require __DIR__ . '/includes/bootstrap.php';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f8f5">
  <meta name="description" content="Thoughtful dental care in a calm, welcoming clinic. Meet the Serene Smile team and plan your visit.">
  <title>Serene Smile Dental Studio</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?=e(url('assets/app.css?v=31'))?>">
</head>
<body class="landing-page">
  <header class="site-header">
    <a class="site-brand" href="<?=e(url('index.php'))?>" aria-label="Serene Smile home"><span class="site-brand-mark"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt="" aria-hidden="true"></span><span>serene<span class="brand-light">smile</span><small>Dental Studio</small></span></a>
    <nav class="site-nav" aria-label="Main navigation"><a href="#care">Our care</a><a href="#team">The team</a><a href="#visit">Your visit</a></nav>
    <a class="site-book" href="<?=e(url('login.php'))?>">Book an appointment <span aria-hidden="true">↗</span></a>
  </header>

  <main>
    <section class="landing-hero">
      <div class="hero-copy">
        <p class="hero-kicker"><span class="kicker-dot"></span> A gentler kind of dentistry</p>
        <h1>Care begins<br>with calm<span class="hero-period">.</span></h1>
        <p class="hero-description">Thoughtful dental care, unhurried conversations, and a team that puts you at ease.</p>
        <div class="hero-actions"><a class="button-primary" href="#visit">Plan your visit <span aria-hidden="true">↗</span></a><a class="text-link" href="#care">Get to know us <span aria-hidden="true">↓</span></a></div>
      </div>
      <div class="hero-visual" aria-label="A welcoming moment at Serene Smile Dental Studio">
        <img class="hero-photo" src="<?=e(url('assets/reception-serene.png'))?>" alt="A welcoming Serene Smile reception desk">
        <div class="photo-caption"><span class="caption-mark"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt="" aria-hidden="true"></span><span><strong>Here for your smile.</strong><small>And everything behind it.</small></span></div>
        <span class="visual-index">A GOOD PLACE TO BEGIN</span>
      </div>
      
    </section>

    <section class="care-section" id="care">
      <div class="section-heading"><p class="section-label">Care, considered</p><h2>Good dentistry starts<br>with <em>listening.</em></h2></div>
      <p class="care-intro">No rushed visits. No confusing explanations. Just a thoughtful team, clear guidance, and care shaped around what you need.</p>
      <div class="care-list"><article><span class="care-number">01</span><div><h3>Care that feels personal</h3><p>We take time to understand your concerns and help you feel comfortable at every step.</p></div><span class="care-symbol" aria-hidden="true">↗</span></article><article><span class="care-number">02</span><div><h3>Clear, thoughtful guidance</h3><p>Know what to expect, why it matters, and what choices are available to you.</p></div><span class="care-symbol" aria-hidden="true">↗</span></article><article><span class="care-number">03</span><div><h3>A calmer kind of visit</h3><p>From the first hello to the last check-in, small details help make the experience easier.</p></div><span class="care-symbol" aria-hidden="true">↗</span></article></div>
    </section>

    <section class="care-promise" aria-label="Our approach"><span aria-hidden="true">“</span><p>A little more time.<br>A lot more <em>care.</em></p><img src="<?=e(url('assets/serene-mark.svg'))?>" alt="" aria-hidden="true"></section>
    <section class="team-section" id="team"><div class="team-photo-wrap"><img src="https://images.pexels.com/photos/3884103/pexels-photo-3884103.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1000" alt="A dentist talking with a smiling patient" loading="lazy"><span class="team-photo-note">A warm welcome<br>at every visit.</span></div><div class="team-copy"><p class="section-label">People make the practice</p><h2>Meet you with<br>care, every time.</h2><p>Our friendly team believes good care begins before the treatment chair. We’re here to answer questions, listen closely, and make each visit feel a little easier.</p><a class="underlined-link" href="#visit">A warm welcome awaits <span aria-hidden="true">↗</span></a></div></section>

    <section class="visit-section" id="visit"><div><p class="section-label">Your next step</p><h2>Ready when<br><em>you are.</em></h2></div><div class="visit-action"><p>Have a question or ready to plan a visit? We’ll help you find a time that works.</p><a class="button-primary" href="<?=e(url('login.php'))?>">Book an appointment <span aria-hidden="true">↗</span></a><small>Serene Smile Dental Studio · Nasugbu, Batangas</small></div><span class="visit-orbit" aria-hidden="true"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt="" aria-hidden="true"></span></section>
  </main>
  <footer class="site-footer"><a class="site-brand footer-brand" href="#top"><span class="site-brand-mark"><img src="<?=e(url('assets/serene-mark.svg'))?>" alt="" aria-hidden="true"></span><span>serene<span class="brand-light">smile</span><small>Dental Studio</small></span></a><p>Care begins with calm.</p><a href="<?=e(url('login.php'))?>">Clinic team sign in</a><span>© <?=date('Y')?> Serene Smile</span></footer>
  <script src="<?=e(url('assets/app.js?v=5'))?>"></script>
</body>
</html>
