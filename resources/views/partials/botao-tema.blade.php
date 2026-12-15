<!-- Botão de tema: lua no claro, sol no escuro. O clique é tratado em resources/js/tema.js -->
<button type="button" data-botao-tema aria-label="Alternar entre tema claro e escuro" aria-pressed="false"
    class="{{ $classe ?? '' }} grid size-11 place-items-center rounded-full border border-linha text-tinta transition hover:-translate-y-px hover:border-marca hover:text-marca active:scale-95">
    <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z" stroke-linejoin="round" />
    </svg>
    <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" stroke-linecap="round" />
    </svg>
</button>
