<!-- Tema claro é o padrão. Aplica o escuro antes da página aparecer, se a pessoa escolheu (evita piscar) -->
<script>
    if (localStorage.getItem('tema') === 'escuro') {
        document.documentElement.classList.add('dark');
    }
</script>
