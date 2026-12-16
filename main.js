// ====================================================================
// assets/js/main.js  —  JavaScript për ndërveprim në faqe
// ====================================================================
// JavaScript ekzekutohet në shfletues (jo në server si PHP).
// Bootstrap (karuseli, menuja, dropdown) ka JavaScript-in e vet; këtu janë vetëm gjërat tona.

// 1) NUMRUESI I ZHANREVE te regjistrimi (duhen të paktën 3)
//    Zhanret janë checkbox-e Bootstrap me klasën "genre-check".
function updateGenreCounter() {
    var counter = document.getElementById('genre-counter');
    if (!counter) return;
    var n = document.querySelectorAll('.genre-check:checked').length;
    counter.textContent = 'Të zgjedhura: ' + n + ' / min. 3';
    counter.classList.toggle('text-success', n >= 3);
}
document.querySelectorAll('.genre-check').forEach(function (box) {
    box.addEventListener('change', updateGenreCounter);
});
updateGenreCounter();

// 2) SHFAQ / FSHEH FJALËKALIMIN: checkbox me data-toggle-password="id_i_inputit"
document.querySelectorAll('[data-toggle-password]').forEach(function (checkbox) {
    checkbox.addEventListener('change', function () {
        var input = document.getElementById(checkbox.dataset.togglePassword);
        input.type = checkbox.checked ? 'text' : 'password';
    });
});

// 3) KONFIRMIM para fshirjes: <form data-confirm="Je i sigurt?">
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!confirm(form.dataset.confirm)) event.preventDefault(); // anulo nëse thotë "Cancel"
    });
});

// 4) KËRKIMI ME IA: kur dërgohet forma, ndrysho butonin që përdoruesi të dijë se po pret
var aiForm = document.getElementById('ai-search-form');
if (aiForm) {
    aiForm.addEventListener('submit', function () {
        var btn = aiForm.querySelector('button[type=submit]');
        btn.textContent = 'IA po mendon...';
        btn.disabled = true;
    });
}
