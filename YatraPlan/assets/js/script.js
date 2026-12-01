document.addEventListener('DOMContentLoaded', function () {
    const revealItems = document.querySelectorAll('.destination-card, .feature-card, .value-card, .suggestion-card');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach(function (item) {
            item.classList.add('reveal-on-scroll');
            observer.observe(item);
        });
    } else {
        revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    }

    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const target = document.querySelector(link.getAttribute('href'));
            if (target) {
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    const converter = document.getElementById('currency-converter');
    if (converter) {
        const amount = document.getElementById('currency-amount');
        const from = document.getElementById('currency-from');
        const to = document.getElementById('currency-to');
        const rate = document.getElementById('currency-rate');
        const output = document.getElementById('currency-result');
        const formatter = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });

        function updateConversion() {
            const value = amount.value.trim() === '' ? NaN : Number(amount.value);
            const nprPerUsd = rate.value.trim() === '' ? NaN : Number(rate.value);
            if (!Number.isFinite(value) || value < 0 || !Number.isFinite(nprPerUsd) || nprPerUsd < 50 || nprPerUsd > 300) {
                output.textContent = 'Enter a valid amount and exchange rate.';
                return;
            }
            const converted = from.value === to.value
                ? value
                : from.value === 'USD' ? value * nprPerUsd : value / nprPerUsd;
            output.textContent = to.value + ' ' + formatter.format(converted);
        }

        [amount, from, to, rate].forEach(function (field) {
            field.addEventListener('input', updateConversion);
            field.addEventListener('change', updateConversion);
        });
        updateConversion();
    }
});