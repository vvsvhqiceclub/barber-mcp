const board = document.querySelector('#board');
let day = '';
let known = null;

async function load() {
    const answer = await fetch(`/board?day=${day}`).catch(() => null);
    if (!answer?.ok) {
        return;
    }

    const html = await answer.text();
    if (html !== board.dataset.html) {
        board.dataset.html = html;
        board.innerHTML = html;
    }

    const mine = [...board.querySelectorAll('[data-booking]')];
    const added = known && mine.find((booking) => !known.includes(booking.dataset.booking));
    known = mine.map((booking) => booking.dataset.booking);
    if (added && added.dataset.day !== day) {
        day = added.dataset.day;
        await load();
    }
}

board.addEventListener('click', (event) => {
    const picked = event.target.closest('button');
    if (picked) {
        day = picked.dataset.day;
        load();
    }
});

load();
setInterval(() => document.hidden || load(), 3000);
