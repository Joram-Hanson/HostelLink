document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('bookingRequestsList');
    const notice = document.getElementById('bookingsStatus');q
    const count = document.getElementById('bookingRequestCount');
    if (!list) return;
    const endpoint = '../../backend/routes/bookings.php';
    const currency = amount => 'GH₵' + Number(amount).toLocaleString('en-GH', {minimumFractionDigits:2,maximumFractionDigits:2});
    function node(tag, text, className) {
        const element = document.createElement(tag);
        element.textContent = text;
        if (className) element.className=className;
        return element;
    }
    async function load() {
        notice.textContent='Loading requests…';
        try {
            const response = await fetch(endpoint,{credentials:'same-origin'});
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load bookings.');
            list.replaceChildren();
            const requests=result.data||[];
            if (count) count.textContent = String(requests.length);
            if (!requests.length) list.append(node('p','No booking requests yet. Choose “Request a room” to get started.'));
            for (const request of requests) {
                const card=node('article','', 'booking-request-card');
                card.append(node('h3',request.hostel_name + ' · ' + request.room_type_name));
                card.append(node('p',request.semester + ' · Move-in: '+request.requested_move_in));
                card.append(node('p',currency(request.price_per_semester)+' / semester'));
                card.append(node('strong','Status: '+request.status));
                if(request.status === 'pending') {
                    const cancel = node('button','Cancel request');
                    cancel.type='button';
                    cancel.className = 'booking-cancel-button';
                    cancel.addEventListener('click',async () => {
                        if(!confirm('Cancel this pending request?')) return;
                        cancel.disabled=true;
                        try {
                            const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':window.HOSTELLINK_CSRF || ''},body:JSON.stringify({action:'cancel',booking_id:Number(request.id)})});
                            const result=await response.json();
                            if(!response.ok || !result.success) throw new Error(result.message || 'Cancellation failed.');
                            await load();
                        } catch(e) {notice.textContent=e.message;cancel.disabled=false;}
                    });
                    card.append(cancel);
                }
                list.append(card);
            }
            notice.textContent='';
        }catch(e){notice.textContent=e.message;}
    }
    load();
    if (new URLSearchParams(location.search).get('section') === 'requests') {
        const nav=document.querySelector('.nav-link[data-section="requests"]');
        if (nav) nav.click();
    }
});
