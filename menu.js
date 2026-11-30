//Serve para gerar o menu em cada página
fetch("menu.html")
    .then(resposta => resposta.text())
    .then(dados => {
        document.getElementById("menu-principal").innerHTML = dados;
    });