// Confirmação de ações destrutivas. É só usabilidade: a permissão é verificada no servidor.
document.addEventListener('submit', function (evento) {
    var texto = evento.target.getAttribute('data-confirmar');
    if (texto && !window.confirm(texto)) {
        evento.preventDefault();
    }
});
