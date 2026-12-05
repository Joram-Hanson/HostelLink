(() => {
    'use strict';
    const el = id => document.getElementById(id);
    const hostel = el('hostel'), roomType = el('roomType'), price = el('price'), submit = el('submitBooking');
    const feedback = el('bookingFeedback');
    const currency = amount => 'GH₵' + Number(amount).toLocaleString('en-GH', {minimumFractionDigits:2, maximumFractionDigits:2});
    let rooms = [];
    function notice(text, error = false) { feedback.textContent = text; feedback.className = error ? 'error' : 'success'; }
    function options(select, data, placeholder, label) {
        select.replaceChildren(new Option(placeholder, ''));
        data.forEach(item => select.add(new Option(label(item), String(item.id))));
    }
    function refresh() {
        const room = rooms.find(item => String(item.id) === roomType.value);
        price.textContent = room ? currency(room.price_per_semester) : '—';
        submit.disabled = !(room && hostel.value && el('semester').value && el('moveIn').value);
    }
    async function fetchJson(path, init = {}) {
        const resp = await fetch(path, {credentials:'same-origin', ...init});
        const json = await resp.json();
        if (!resp.ok || json.success === false) throw new Error(json.message || json.error || 'Request failed');
        return json;
    }
    async function loadHostels() {
        try {
            const data = await fetchJson('../../backend/api/hostels.php');
            const list = data.data || [];
            options(hostel, list, 'Choose a hostel', h => h.name + ' — ' + h.university);
            const slug = new URLSearchParams(location.search).get('slug');
            const id = new URLSearchParams(location.search).get('hostel_id');
            const match = list.find(h => String(h.id) === id || h.slug === slug);
            if (match) hostel.value = String(match.id);
            await loadRooms();
        } catch(e) { notice('Unable to load hostels: ' + e.message,true); options(hostel, [], 'Hostels unavailable', h=>h.name); }
    }
    async function loadRooms() {
        rooms = []; options(roomType, [], 'Choose a room type', r=>r.name);
        roomType.disabled = true; refresh();
        if (!hostel.value) return;
        try {
            const result = await fetchJson('../../backend/api/room-types.php?hostel_id=' + encodeURIComponent(hostel.value));
            rooms = result.data || [];
            options(roomType, rooms, 'Choose a room type', r=>r.name + ' — ' + currency(r.price_per_semester));
            roomType.disabled = false;
            const wanted = new URLSearchParams(location.search).get('room');
            const match = rooms.find(r => r.name === wanted);
            if (match) roomType.value = String(match.id);
            refresh();
        } catch(e) { notice('Unable to load rooms: ' + e.message, true); }
    }
    const today = new Date();
    const currentYear = today.getFullYear();
    const semester = el('semester');
    for (let y = currentYear-1; y <= currentYear+2; y++) {
        for (const s of [1,2]) semester.add(new Option(`${y}/${y+1} Semester ${s}`, `${y}/${y+1} Semester ${s}`));
    }
    semester.value = `${currentYear}/${currentYear+1} Semester 1`;
    const isoToday = [today.getFullYear(),String(today.getMonth()+1).padStart(2,'0'),String(today.getDate()).padStart(2,'0')].join('-');
    el('moveIn').min = isoToday;
    const maxDate = new Date(today.getFullYear() + 2, today.getMonth(), today.getDate());
    el('moveIn').max = [maxDate.getFullYear(),String(maxDate.getMonth()+1).padStart(2,'0'),String(maxDate.getDate()).padStart(2,'0')].join('-');
    el('moveIn').value = isoToday;
    hostel.addEventListener('change', loadRooms);
    [roomType,semester,el('moveIn')].forEach(input => input.addEventListener('change',refresh));
    el('bookingForm').addEventListener('submit',async event => {
        event.preventDefault();
        if(submit.disabled) return;
        submit.disabled = true; notice('Submitting…');
        try {
            const result = await fetchJson('../../backend/routes/bookings.php', {
                method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':window.HOSTELLINK_CSRF},
                body:JSON.stringify({action:'create',hostel_id:Number(hostel.value),room_type_id:Number(roomType.value),semester:semester.value,requested_move_in:el('moveIn').value,message:el('message').value})
            });
            notice(result.message);
            window.location.href = 'dashboard.php?section=requests';
        } catch(e) {notice(e.message,true);refresh();}
    });
    loadHostels();
})();
