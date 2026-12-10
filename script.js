const roomList = document.getElementById('room-list');
const roomSelect = document.getElementById('room-select');
const bookingForm = document.getElementById('booking-form');
const messageBox = document.getElementById('booking-message');
const checkIn = document.getElementById('check-in');
const checkOut = document.getElementById('check-out');

const today = new Date();
const localDate = new Date(today.getTime() - today.getTimezoneOffset()*60000).toISOString().slice(0,10);
checkIn.min = localDate; checkOut.min = localDate;

function money(value) { return 'Rs ' + Number(value).toLocaleString('en-PK'); }
function showMessage(el, text, type='success') {
  el.textContent = text; el.className = 'message ' + type;
}
function roomCard(room) {
  return `<article class="room-card"><div class="room-visual ${room.type_name.toLowerCase()}"><span>${room.type_name.toUpperCase()}</span><div class="room-symbol">GH</div></div>
  <div class="room-info"><div class="room-meta"><span>${room.capacity} GUESTS</span><span>ROOM ${room.room_number}</span></div><h3>${room.type_name} Room</h3><p>${room.description || 'A comfortable and welcoming stay.'}</p><div class="room-bottom"><b>${money(room.base_price)} <small>/ night</small></b><a href="#booking" data-room="${room.room_id}">Book this room ↗</a></div></div></article>`;
}
async function loadRooms() {
  try {
    const res = await fetch('api.php?action=rooms'); const data = await res.json();
    roomList.innerHTML = data.rooms.length ? data.rooms.map(roomCard).join('') : '<p>No rooms currently available.</p>';
    roomList.querySelectorAll('[data-room]').forEach(a => a.addEventListener('click', () => {
      roomSelect.value = a.dataset.room;
    }));
  } catch(e) { roomList.innerHTML = '<p>Unable to load rooms. Check database connection.</p>'; }
}
async function checkAvailability() {
  const ci = checkIn.value, co = checkOut.value;
  if (!ci || !co || co <= ci) { showMessage(messageBox, 'Choose a valid check-in and check-out date first.', 'error'); return; }
  const button = document.getElementById('check-availability');
  button.disabled = true; button.textContent = 'Checking…';
  try {
    const res = await fetch('api.php?action=availability', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({check_in:ci,check_out:co})});
    const data = await res.json();
    roomSelect.innerHTML = '<option value="">Choose an available room</option>' + data.rooms.map(r =>
      `<option value="${r.room_id}">${r.room_number} · ${r.type_name} · ${money(r.base_price)}/night · up to ${r.capacity} guests</option>`).join('');
    showMessage(messageBox, data.rooms.length ? `${data.rooms.length} room(s) available. Select one from the room list.` : 'No rooms are available for those dates. Try different dates.', data.rooms.length ? 'success':'error');
  } catch(e) { showMessage(messageBox,'Could not check availability. Please try again.','error'); }
  finally { button.disabled = false; button.textContent = 'Check room availability'; }
}
document.getElementById('check-availability').addEventListener('click', checkAvailability);
checkIn.addEventListener('change', () => { checkOut.min = checkIn.value || localDate; if (checkOut.value && checkOut.value <= checkIn.value) checkOut.value=''; });

bookingForm.addEventListener('submit', async e => {
  e.preventDefault();
  if (!roomSelect.value) { showMessage(messageBox,'Please check availability and select a room first.','error'); return; }
  const button = bookingForm.querySelector('button[type="submit"]');
  button.disabled = true; button.textContent = 'Saving reservation…';
  const payload = Object.fromEntries(new FormData(bookingForm).entries());
  try {
    const res = await fetch('api.php?action=book',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Booking could not be completed.');
    showMessage(messageBox,`Reservation confirmed! Booking code: ${data.booking_code}. ${data.nights} night(s), total ${money(data.total_amount)}. Payment: ${data.payment_status}. Please save your booking code.`, 'success');
    bookingForm.reset(); roomSelect.innerHTML='<option value="">Select dates to check availability first</option>';
    checkIn.min=localDate; checkOut.min=localDate; loadRooms();
  } catch(err) { showMessage(messageBox,err.message,'error'); }
  finally { button.disabled=false; button.textContent='Confirm reservation →'; }
});

document.getElementById('lookup-form').addEventListener('submit', async e => {
  e.preventDefault();
  const code = new FormData(e.currentTarget).get('code');
  const out = document.getElementById('lookup-result'); out.innerHTML='<p class="muted">Searching…</p>';
  try {
    const res = await fetch('api.php?action=lookup&code='+encodeURIComponent(code));
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    const b=data.booking;
    out.innerHTML=`<div class="lookup-card"><div><span class="eyebrow">RESERVATION FOUND</span><h3>${b.booking_code}</h3><p>${b.full_name} · Room ${b.room_number} (${b.type_name})</p></div><div class="lookup-details"><span>Check-in <b>${b.check_in}</b></span><span>Check-out <b>${b.check_out}</b></span><span>Total <b>${money(b.total_amount)}</b></span><span>Status <b>${b.booking_status}</b></span><span>Payment <b>${b.payment_status || 'Not recorded'}</b></span></div></div>`;
  } catch(err) { out.innerHTML=`<div class="message error">${err.message}</div>`; }
});
loadRooms();
