function mascaraCPF(input) {
    let valor = input.value.replace(/\D/g, "");
    
    if (valor.length > 3) valor = valor.replace(/^(\d{3})(\d)/, "$1.$2");
    if (valor.length > 6) valor = valor.replace(/^(\d{3})\.(\d{3})(\d)/, "$1.$2.$3");
    if (valor.length > 9) valor = valor.replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, "$1.$2.$3-$4");
    
    input.value = valor;
}

function mascaraTelefone(input) {
    let digitos = input.value.replace(/\D/g, "").slice(0, 11);
    let valor = "";

    if (digitos.length > 10) valor = digitos.replace(/^(\d{2})(\d{5})(\d{4})$/, "($1) $2-$3");
    else if (digitos.length > 6) valor = digitos.replace(/^(\d{2})(\d{4})(\d{0,4})$/, "($1) $2-$3");
    else if (digitos.length > 2) valor = digitos.replace(/^(\d{2})(\d{0,4})$/, "($1) $2");
    else if (digitos.length > 0) valor = "(" + digitos;

    input.value = valor;
}

function mascaraRG(input) {
    let limpo = "";
    for (const c of input.value.toUpperCase()) {
        if (/\d/.test(c)) {
            limpo += c;
        } else if (c === "X" && limpo.length === 8) {
            limpo += c;   // X só é aceito como último caractere
        }
    }
    limpo = limpo.slice(0, 9);

    let valor = limpo.slice(0, 2);
    if (limpo.length > 2) valor += "." + limpo.slice(2, 5);
    if (limpo.length > 5) valor += "." + limpo.slice(5, 8);
    if (limpo.length > 8) valor += "-" + limpo.slice(8, 9);

    input.value = valor;
}

//FUNÇÕES DA PARTE DO RELATÓRIO
function mostrarFormulario(idFormulario) {
        // Seleciona todas as divs que possuem a classe formulario-secao
        const formularios = document.querySelectorAll('.formulario-secao');
        
        // Remove a classe 'ativo' de todas elas (escondendo-as)
        formularios.forEach(form => {
            form.classList.remove('ativo');
        });

        // Adiciona a classe 'ativo' apenas na div que foi clicada
        const formSelecionado = document.getElementById(idFormulario);
        if (formSelecionado) {
            formSelecionado.classList.add('ativo');
        }
    }


function gerarRelatorio(idRelatorio) {
    // Seleciona todas as divs que possuem a classe formulario-secao
    const relatorios = document.querySelectorAll('.formulario-secao');

    // Remove a classe 'ativo' de todas elas (escondendo-as)
    relatorios.forEach(relatorio => {
        relatorio.classList.remove('ativo');
    });

    // 2. Mostra apenas o relatório selecionado
    const relatorioSelecionado = document.getElementById(idRelatorio);
    if (relatorioSelecionado) {
        relatorioSelecionado.classList.add('ativo');
    }

}

// Volta para a tela inicial de botões de relatório
function voltarParaBotoes() {
    gerarRelatorio('secao-botoes');
}

// Preenche os selects dos formulários cadastra e altera de atendimento com os dados do arquivo JSON
// Adiciona uma <option> para cada item da lista dentro do select
function preencherSelect(select, itens, campoValor, montaTexto) {
    if (!select) {
        return;
    }
    itens.forEach(item => {
        const opcao = document.createElement('option');
        opcao.value = item[campoValor];          // é isso que o PHP recebe no POST
        opcao.textContent = montaTexto(item);    // é isso que o usuário vê
        select.appendChild(opcao);
    });
}

function carregarOpcoesAtendimento() {
    // 'select#' garante que só pega os <select> do atendimento.html
    // (em outras páginas, ids como "alt-cliente" são <div>)
    if (!document.querySelector('select#cad-cliente')) {
        return;
    }

    fetch('dados.json', { cache: 'no-store' })
        .then(resposta => resposta.json())
        .then(dados => {
            ['cad', 'alt'].forEach(prefixo => {
                preencherSelect(
                    document.querySelector('select#' + prefixo + '-cliente'),
                    dados.clientes, 'CPF',
                    c => c.nome + ' - ' + c.CPF
                );
                preencherSelect(
                    document.querySelector('select#' + prefixo + '-animal'),
                    dados.animais, 'ID',
                    a => a.nome + ' (ID ' + a.ID + ')'
                );
                preencherSelect(
                    document.querySelector('select#' + prefixo + '-funcionario'),
                    dados.funcionarios, 'matricula',
                    f => f.nome + ' - ' + f.matricula
                );
            });
        });
}

document.addEventListener('DOMContentLoaded', carregarOpcoesAtendimento);


// RELATÓRIOS: preenche as tabelas com os dados do arquivo JSON
// Adiciona uma linha (<tr>) na tabela, uma célula para cada valor
function adicionarLinha(tabela, valores) {
    const linha = tabela.insertRow(-1);
    valores.forEach(valor => {
        linha.insertCell(-1).textContent = valor;   // textContent evita injeção de HTML
    });
}

// Preenche a tabela do relatório. 'colunas' é uma lista de funções, uma por coluna
function preencherRelatorio(idRelatorio, itens, colunas, mensagemVazia) {
    const tabela = document.querySelector('#' + idRelatorio + ' table');
    if (!tabela) {
        return;
    }
    if (itens.length === 0) {
        const linha = tabela.insertRow(-1);
        const celula = linha.insertCell(-1);
        celula.colSpan = colunas.length;
        celula.textContent = mensagemVazia;
        return;
    }
    itens.forEach(item => {
        adicionarLinha(tabela, colunas.map(coluna => coluna(item)));
    });
}

// Converte 2020-02-02 em 02/02/2020
function formataData(data) {
    return data.split('-').reverse().join('/');
}

function carregarRelatorios() {
    // só roda na página relatorio.html
    if (!document.getElementById('relatorio-clientes')) {
        return;
    }

    fetch('dados.json', { cache: 'no-store' })
        .then(resposta => resposta.json())
        .then(dados => {
            preencherRelatorio('relatorio-clientes', dados.clientes, [
                c => c.nome,
                c => c.CPF,
                c => c.telefone,
                c => c.email
            ], 'Nenhum cliente cadastrado.');

            preencherRelatorio('relatorio-funcionarios', dados.funcionarios, [
                f => f.nome,
                f => f.matricula,
                f => f.qualificacao,
                f => f.descricao_funcao,
                f => f.carga_horaria + ' horas'
            ], 'Nenhum funcionário cadastrado.');

            preencherRelatorio('relatorio-animais', dados.animais, [
                a => a.nome,
                a => a.peso + ' kg',
                a => a.altura + ' cm',
                a => a.especie,
                a => a.sexo
            ], 'Nenhum animal cadastrado.');

            // O atendimento guarda só os identificadores (CPF, ID, matrícula),
            // então procuramos o nome de cada um nas outras listas
            preencherRelatorio('relatorio-atendimentos', dados.atendimentos, [
                a => a.codigo,
                a => formataData(a.data),
                a => {
                    const cliente = dados.clientes.find(c => c.CPF === a.cliente.CPF);
                    return cliente ? cliente.nome : '(não encontrado)';
                },
                a => {
                    const animal = dados.animais.find(an => an.ID === a.animal.ID);
                    return animal ? animal.nome : '(não encontrado)';
                },
                a => {
                    const funcionario = dados.funcionarios.find(f => f.matricula === a.funcionario.matricula);
                    return funcionario ? funcionario.nome : '(não encontrado)';
                }
            ], 'Nenhum atendimento realizado.');
        });
}

document.addEventListener('DOMContentLoaded', carregarRelatorios);
