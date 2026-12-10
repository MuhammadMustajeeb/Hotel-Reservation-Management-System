<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Grand Haven Hotel | Reservations</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="#"><span class="brand-mark">GH</span><span>GRAND HAVEN<small>HOTEL & SUITES</small></span></a>
  <nav><a href="#rooms">Rooms</a><a href="#booking">Reservations</a><a href="#lookup">Find Booking</a><a class="nav-admin" href="admin.php">Admin Portal ↗</a></nav>
</header>
<main>
  <section class="hero">
    <div class="hero-content">
      <p class="eyebrow">A STAY TO REMEMBER</p>
      <h1>Comfort meets<br><em>exceptional hospitality.</em></h1>
      <p class="hero-copy">Thoughtfully designed rooms, warm service and a peaceful place to make every journey feel special.</p>
      <a class="btn btn-gold" href="#booking">Reserve your stay <span>→</span></a>
    </div>
    <div class="hero-note"><span class="note-line"></span><span>YOUR COMFORT, OUR PRIORITY</span></div>
  </section>

  <section class="intro section-wrap">
    <div><p class="eyebrow">WELCOME TO GRAND HAVEN</p><h2>More than a room.<br><em>A better experience.</em></h2></div>
    <p class="intro-copy">Whether you're visiting for business or taking time away, enjoy comfort, convenience and attentive service from check-in to check-out.</p>
  </section>

  <section class="rooms-section section-wrap" id="rooms">
    <div class="section-heading"><div><p class="eyebrow">STAY YOUR WAY</p><h2>Rooms & suites</h2></div><p>Choose the space that suits your stay.</p></div>
    <div id="room-list" class="room-grid"><div class="loading">Loading available rooms…</div></div>
  </section>

  <section class="booking-section" id="booking">
    <div class="section-wrap booking-layout">
      <div class="booking-intro"><p class="eyebrow">PLAN YOUR STAY</p><h2>Make a reservation</h2><p>Enter your details and dates. The system checks room availability directly from our database.</p>
        <div class="booking-points"><span>01 <b>Choose dates</b></span><span>02 <b>Select a room</b></span><span>03 <b>Confirm booking</b></span></div>
      </div>
      <form id="booking-form" class="booking-card">
        <div class="form-title"><h3>Reservation details</h3><span>ALL FIELDS REQUIRED</span></div>
        <div class="form-grid">
          <label>Full name<input name="full_name" required placeholder="Your full name"></label>
          <label>Email address<input name="email" type="email" required placeholder="you@example.com"></label>
          <label>Phone number<input name="phone" required placeholder="+92 300 1234567"></label>
          <label>Number of guests<select name="guests"><option value="1">1 Guest</option><option value="2" selected>2 Guests</option><option value="3">3 Guests</option><option value="4">4 Guests</option></select></label>
          <label>Check-in<input name="check_in" id="check-in" type="date" required></label>
          <label>Check-out<input name="check_out" id="check-out" type="date" required></label>
          <label class="full">Address (optional)<input name="address" placeholder="City, area or postal address"></label>
          <label class="full">Available room<select name="room_id" id="room-select" required><option value="">Select dates to check availability first</option></select></label>
          <label class="full">Payment method<select name="payment_method"><option>Cash</option><option>Card</option><option>Bank Transfer</option><option>Online</option></select></label>
        </div>
        <div class="form-actions"><button class="btn btn-dark" type="button" id="check-availability">Check room availability</button><button class="btn btn-gold" type="submit">Confirm reservation →</button></div>
        <p class="form-hint">Cash payments are recorded as pending. Other methods are recorded as paid for this academic demo.</p>
        <div id="booking-message" class="message" role="status"></div>
      </form>
    </div>
  </section>

  <section class="lookup-section section-wrap" id="lookup">
    <div><p class="eyebrow">ALREADY BOOKED?</p><h2>Find your reservation</h2><p>Enter the booking code you received after making a reservation.</p></div>
    <form id="lookup-form" class="lookup-form"><input name="code" required placeholder="e.g. HR261122ABC123"><button class="btn btn-dark">Find booking →</button></form>
    <div id="lookup-result"></div>
  </section>
</main>
<footer><a class="brand footer-brand" href="#"><span class="brand-mark">GH</span><span>GRAND HAVEN<small>HOTEL & SUITES</small></span></a><p>© 2026 Grand Haven Hotel · DBMS Lab Project</p><a href="admin.php">Administrator login</a></footer>
<script src="script.js"></script>
</body></html>
