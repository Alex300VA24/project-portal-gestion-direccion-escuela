<script>
    (() => {
        const preferences = { theme: 'light', contrast: 'normal', fontSize: 'normal' };

        try {
            if (localStorage.getItem('portal-theme') === 'dark') preferences.theme = 'dark';
            if (localStorage.getItem('portal-contrast') === 'alto') preferences.contrast = 'alto';
            const size = localStorage.getItem('portal-font-size');
            if (['grande', 'xl'].includes(size)) preferences.fontSize = size;
        } catch {}

        Object.assign(document.documentElement.dataset, preferences);
    })();
</script>
