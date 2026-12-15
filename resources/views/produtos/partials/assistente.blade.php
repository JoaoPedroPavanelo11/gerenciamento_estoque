{{-- Chat da lateral. A conversa fica só no navegador (sessionStorage) e some ao fechar a aba --}}
<button type="button" id="abrir-assistente" class="botao fixed bottom-5 right-5 z-40 shadow-lg" aria-controls="assistente" aria-expanded="false">
    Assistente
</button>

<aside id="assistente" hidden
    class="fixed inset-y-0 right-0 z-50 flex w-full flex-col border-l border-linha bg-superficie shadow-2xl sm:w-[400px]"
    aria-label="Assistente do estoque"
    data-csrf="{{ csrf_token() }}">
    <div class="flex items-center justify-between gap-3 border-b border-linha px-5 py-4">
        <div>
            <h2 class="titulo text-[1.5rem] leading-none">Assistente</h2>
            <p class="mt-1 text-xs text-suave">Nada muda no estoque sem você confirmar</p>
        </div>
        <button type="button" data-fechar class="botao-contorno botao-p" aria-label="Fechar o assistente">Fechar</button>
    </div>

    <div data-mensagens class="flex flex-1 flex-col gap-3 overflow-y-auto px-5 py-5" aria-live="polite"></div>

    <form data-formulario class="flex gap-2 border-t border-linha px-5 py-4">
        <label for="mensagem-assistente" class="sr-only">Mensagem para o assistente</label>
        <input id="mensagem-assistente" name="mensagem" maxlength="500" autocomplete="off"
            class="campo min-w-0 flex-1" placeholder="Ex: entrada 20 areia a 6,50">
        <button type="submit" class="botao botao-p">Enviar</button>
    </form>
</aside>
