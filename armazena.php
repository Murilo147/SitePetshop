<?php
    header('Content-Type: text/html; charset=utf-8');

    require_once 'objetos.php';

    // Inicia a sessão se ainda não estiver ativa
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    class Armazenamento {
        private array $clientes = [];
        private array $funcionarios = [];
        private array $animais = [];
        private array $atendimentos = [];
        private string $dadosJson;

        // Construtor que recebe o caminho do arquivo json
        public function __construct(string $dadosJson) {
            $this->dadosJson = $dadosJson;
            $this->carregaDados();
        }

        // Método para carregar os dados do arquivo json
        public function carregaDados() {

            // se ele nao existir, cria o arquivo com a estrutura inicial
            if (file_exists($this->dadosJson) === false) {
                file_put_contents($this->dadosJson, json_encode([
                    'clientes' => [],
                    'funcionarios' => [],
                    'animais' => [],
                    'atendimentos' => [],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
            $conteudo = file_get_contents($this->dadosJson);
            $dados = json_decode($conteudo, true);

            // verifica se houve erro na decodificação do json
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Erro ao decodificar o arquivo json');
            }

            // verifica se a estrutura do json é válida
            if ((!isset($dados['clientes'], $dados['funcionarios'], $dados['animais'], $dados['atendimentos'])) 
                or (!is_array($dados['clientes']) or !is_array($dados['funcionarios']) or !is_array($dados['animais']) 
                or !is_array($dados['atendimentos']))) {

                throw new Exception('Estrutura de dados inválida no arquivo JSON.');

            }

            foreach ($dados['clientes'] as $clienteData) {
                $cliente = new Cliente(
                $clienteData['nome'],
                $clienteData['email'],
                $clienteData['telefone'],
                $clienteData['RG'],
                $clienteData['CPF']
                );
                $this->adicionaCliente($cliente);
            }

            foreach ($dados['funcionarios'] as $funcionarioData) {
                $funcionario = new Funcionario(
                $funcionarioData['nome'],
                $funcionarioData['matricula'],
                $funcionarioData['qualificacao'],
                $funcionarioData['descricao_funcao'],
                $funcionarioData['carga_horaria']
                );

                $this->adicionaFuncionario($funcionario);
            }

            foreach ($dados['animais'] as $animalData) {
                $animal = new Animal(
                $animalData['nome'],
                $animalData['especie'],
                $animalData['peso'],
                $animalData['altura'],
                $animalData['sexo']
                );
                $animal->setID($animalData['ID']);
                $this->adicionaAnimal($animal);
            }

            // atualiza o próximo ID do Animal com base no ultimo ID no array
            if (!empty($dados['animais'])) {
                Animal::atualizaProxID(max(array_column($dados['animais'], 'ID')));
            }

            foreach ($dados['atendimentos'] as $atendimentoData) {
                $cliente = $this->consultaCliente($atendimentoData['cliente']['CPF']);
                $animal = $this->consultaAnimal($atendimentoData['animal']['ID']);
                $funcionario = $this->consultaFuncionario($atendimentoData['funcionario']['matricula']);

                if ($cliente !== null && $animal !== null && $funcionario !== null) {
                    $atendimento = new Atendimento(
                    $atendimentoData['codigo'],
                    $atendimentoData['data'],
                    $cliente,
                    $animal,
                    $funcionario
                    );
                    $this->adicionaAtendimento($atendimento);
                }
            }
        }

        // grava os dados no arquivo json transformando os objetos em arrays
        public function salvarDados() {
            $dados = [
                'clientes' => [],
                'funcionarios' => [],
                'animais' => [],
                'atendimentos' => [],
            ];
            foreach ($this->clientes as $cliente) {
                $dados['clientes'][] = $cliente->toArray();
            }
            foreach ($this->funcionarios as $funcionario) {
                $dados['funcionarios'][] = $funcionario->toArray();
            }
            foreach ($this->animais as $animal) {
                $dados['animais'][] = $animal->toArray();
            }
            foreach ($this->atendimentos as $atendimento) {
                $dados['atendimentos'][] = $atendimento->toArray();
            }

            $textoJson = json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if ($textoJson === false) {
                throw new Exception('Erro ao codificar os dados em json');
            }

            $resultado = file_put_contents($this->dadosJson, $textoJson, LOCK_EX);
            if ($resultado === false) {
                throw new Exception('Erro ao salvar os dados no arquivo json');
            }
        }

        public function adicionaCliente(Cliente $cliente) {
            $this->clientes[] = $cliente;
        }

        public function listaClientes(): array {
            return $this->clientes;
        }

        public function consultaCliente(string $cpf): ?Cliente {

            foreach ($this->listaClientes() as $cliente) {
                if ($cliente->getCpf() === $cpf) {
                    return $cliente;
                }
            }
            return null;

        }

        public function cadastraCliente(
        string $nome, 
        string $telefone, 
        string $email, 
        string $rg, 
        string $cpf): ?Cliente {

            if ($this->consultaCliente($cpf) !== null) {
                return null;
            }
            $cliente = new Cliente($nome, $email, $telefone, $rg, $cpf);
            $this->adicionaCliente($cliente);
            $this->salvarDados();
            return $cliente;

        }

        public function alteraCliente(
        string $cpf, 
        string $telefone, 
        string $email) {

            $cliente = $this->consultaCliente($cpf);
            if ($cliente === null) {
                return false;
            }
            if (trim($telefone) !== '') {
                $cliente->setTelefone($telefone);
            }
            if (trim($email) !== '') {
                $cliente->setEmail($email);
            }

            $this->salvarDados();

        }

        public function removeCliente(string $cpf) {

            $cliente = $this->consultaCliente($cpf);
            if ($cliente === null) {
                return false;
            }
            $indice = array_search($cliente, $this->clientes);
            if ($indice !== false) {
                unset($this->clientes[$indice]);
                $this->clientes = array_values($this->clientes);
            }

            $this->salvarDados();

        }

        public function adicionaFuncionario(Funcionario $funcionario) {
            $this->funcionarios[] = $funcionario;
        }

        public function listaFuncionarios(): array {
            return $this->funcionarios;
        }

        public function consultaFuncionario(int $matricula): ?Funcionario {
            foreach ($this->listaFuncionarios() as $funcionario) {
                if ($funcionario->getMatricula() === $matricula) {
                    return $funcionario;
                }
            }
            return null;

        }

        public function cadastraFuncionario(
        string $nome, 
        int $matricula, 
        string $qualificacao, 
        string $descricao_funcao, 
        int $carga_horaria): ?Funcionario {

            if ($this->consultaFuncionario($matricula) !== null) {
                return null;
            }
            $funcionario = new Funcionario($nome, $matricula, $qualificacao, $descricao_funcao, $carga_horaria);
            $this->adicionaFuncionario($funcionario);
            $this->salvarDados();
            return $funcionario;

        }

        public function alteraFuncionario(
        int $matricula, 
        string $qualificacao, 
        string $descricao_funcao, 
        string|int $carga_horaria) {

            $funcionario = $this->consultaFuncionario($matricula);
            if ($funcionario === null) {
                return false;
            }
            if (trim($qualificacao) !== '') {
                $funcionario->setQualificacao($qualificacao);
            }
            if (trim($descricao_funcao) !== '') {
                $funcionario->setDescricaoFuncao($descricao_funcao);
            }
            if ($carga_horaria !== '') {
                if (is_numeric($carga_horaria) && (int)$carga_horaria > 0) {
                    $funcionario->setCargaHoraria((int)$carga_horaria);
                }
            }

            $this->salvarDados();

        }

        public function removeFuncionario(int $matricula) {

            $funcionario = $this->consultaFuncionario($matricula);
            if ($funcionario === null) {
                return false;
            }
            $indice = array_search($funcionario, $this->funcionarios);
            if ($indice !== false) {
                unset($this->funcionarios[$indice]);
                $this->funcionarios = array_values($this->funcionarios);
            }

            $this->salvarDados();

        }

        public function adicionaAnimal(Animal $animal) {
            $this->animais[] = $animal;
        }

        public function listaAnimais(): array {
            return $this->animais;
        }
        
        public function consultaAnimal(int $ID): ?Animal {
            foreach ($this->listaAnimais() as $animal) {
                if ($animal->getID() === $ID) {
                    return $animal;
                }
            }
            return null;

        }

        // o ID do animal é gerado automaticamente, então não precisa ser passado como parâmetro
        public function cadastraAnimal(
        string $nome, 
        string $especie, 
        float $peso, 
        float $altura, 
        string $sexo): ?Animal {

            $animal = new Animal($nome, $especie, $peso, $altura, $sexo);
            $this->adicionaAnimal($animal);
            $this->salvarDados();
            return $animal;

        }

        public function alteraAnimal(
        int $ID,
        string $nome,
        string|float $peso, 
        string|float $altura) {

            $animal = $this->consultaAnimal($ID);
            if ($animal === null) {
                return false;
            }
            if (trim($nome) !== '') {
                $animal->setNome($nome);
            }
            if ($peso !== '') {
                if (is_numeric($peso) && (float)$peso > 0) {
                    $animal->setPeso((float)$peso);
                }
            }
            if ($altura !== '') {
                if (is_numeric($altura) && (float)$altura > 0) {
                    $animal->setAltura((float)$altura);
                }
            }

            $this->salvarDados();

        }

        public function removeAnimal(int $ID) {

            $animal = $this->consultaAnimal($ID);
            if ($animal === null) {
                return false;
            }
            $indice = array_search($animal, $this->animais);
            if ($indice !== false) {
                unset($this->animais[$indice]);
                $this->animais = array_values($this->animais);
            }

            $this->salvarDados();

        }

        public function adicionaAtendimento(Atendimento $atendimento) {
            $this->atendimentos[] = $atendimento;
        }

        public function listaAtendimentos(): array {
            return $this->atendimentos;
        }

        public function consultaAtendimento(int $codigo): ?Atendimento {
            foreach ($this->listaAtendimentos() as $atendimento) {
                if ($atendimento->getCodigo() === $codigo) {
                    return $atendimento;
                }
            }
            return null;

        }

        public function cadastraAtendimento(
        int $codigo, 
        string $data, 
        Cliente $cliente, 
        Animal $animal, 
        Funcionario $funcionario): ?Atendimento {

            if ($this->consultaAtendimento($codigo) !== null) {
                return null;
            }
            $atendimento = new Atendimento($codigo, $data, $cliente, $animal, $funcionario);
            $this->adicionaAtendimento($atendimento);
            $this->salvarDados();
            return $atendimento;

        }

        public function alteraAtendimento(
        int $codigo,
        string $data, 
        string|Cliente $cliente,
        string|Animal $animal,
        string|Funcionario $funcionario) {

            $atendimento = $this->consultaAtendimento($codigo);
            if ($atendimento === null) {
                return false;
            }
            if ($cliente !== '') {
                $atendimento->setCliente($cliente);
            }
            if ($funcionario !== '') {
                $atendimento->setFuncionario($funcionario);
            }
            if ($animal !== '') {
                $atendimento->setAnimal($animal);
            }
            if ($data !== '') {
                $atendimento->setData($data);
            }

            $this->salvarDados();

        }

        public function removeAtendimento(int $codigo) {

            $atendimento = $this->consultaAtendimento($codigo);
            if ($atendimento === null) {
                return false;
            }
            $indice = array_search($atendimento, $this->atendimentos);
            if ($indice !== false) {
                unset($this->atendimentos[$indice]);
                $this->atendimentos = array_values($this->atendimentos);
            }

            $this->salvarDados();

        }

    }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Cria uma instância da classe Armazenamento com o caminho do arquivo json
        $armazenamento = new Armazenamento(__DIR__ . '/dados.json');
        /* Verifica a ação recebida do formulário, seja cadastrar, consultar, alterar ou remover, 
           e chama o método correspondente da classe Armazenamento */
        $acao = $_POST['acao'] ?? '';
        switch ($acao) {
            case 'cadastrar_cliente':
                $cliente = $armazenamento->cadastraCliente(
                    $_POST['nome_cadastro'],
                    $_POST['telefone_cadastro'],
                    $_POST['email_cadastro'],
                    $_POST['rg_cadastro'],
                    $_POST['cpf_cadastro']
                );
                if ($cliente === null) {
                    echo '<h3>Cliente já existe!</h3><br>';
                } else {
                    echo '<h3>Cliente cadastrado com sucesso!</h3><br>';
                }
                echo '<a href="cliente.html"><h3>Voltar ao menu</h3></a>';
                break;
            
            case 'consultar_cliente':
                $cpf = $_POST['cpf_consulta'];
                $cliente = $armazenamento->consultaCliente($cpf);
                if ($cliente === null) {
                    echo '<h3>Cliente não encontrado!</h3><br>';
                } else {
                    echo '<h3>Cliente encontrado!</h3><br>Nome: ' . htmlspecialchars($cliente->getNome(),  ENT_QUOTES, 'UTF-8') . 
                    '<br>Telefone: ' . $cliente->getTelefone() . '<br>E-mail: ' . $cliente->getEmail() . '<br>RG: ' . $cliente->getRG() . 
                    '<br>CPF: ' . $cliente->getCPF();
                }
                echo '<a href="cliente.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'alterar_cliente':
                $cpf = $_POST['cpf_pesquisa_alteracao'];
                $telefone = $_POST['telefone_alteracao'] ?? '';
                $email = $_POST['email_alteracao'] ?? '';
                if (($armazenamento->alteraCliente($cpf, $telefone, $email)) === false) {
                    echo '<h3>Cliente não encontrado! CPF não correspondente.</h3><br>';
                } else {
                    echo '<h3>Cliente alterado com sucesso!</h3><br><h4>Consulte para ver as mudanças.</h4><br>';
                }
                echo '<a href="cliente.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'remover_cliente':
                $cpf = $_POST['cpf_pesquisa_remocao'];

                if (($armazenamento->removeCliente($cpf)) === false) {
                    echo '<h3>Cliente não existe! Impossível remover.</h3><br>';
                } else {
                    echo '<h3>Cliente removido com sucesso!</h3><br>';
                }
                echo '<a href="cliente.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'cadastrar_funcionario':
                $funcionario = $armazenamento->cadastraFuncionario(
                    $_POST['nome_cadastro'],
                    (int)$_POST['matricula_cadastro'],
                    $_POST['qualificacao_cadastro'],
                    $_POST['descricao_funcao_cadastro'],
                    (int)$_POST['carga_horaria_cadastro']
                );
                if ($funcionario === null) {
                    echo '<h3>Funcionário já existe!</h3><br>';
                } else {
                    echo '<h3>Funcionário cadastrado com sucesso!</h3><br>';
                }
                echo '<a href="funcionario.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'consultar_funcionario':
                $matricula = (int)$_POST['matricula_consulta'];
                $funcionario = $armazenamento->consultaFuncionario($matricula);
                if ($funcionario === null) {
                    echo '<h3>Funcionário não encontrado.</h3><br>';
                } else {
                    echo '<h3>Funcionário encontrado:</h3><br>Nome: ' . htmlspecialchars($funcionario->getNome(), ENT_QUOTES, 'UTF-8') . 
                    '<br>Número da Matrícula: ' . $funcionario->getMatricula() . '<br>Qualificação: ' . $funcionario->getQualificacao() . 
                    '<br>Descrição da Função: ' . $funcionario->getDescricaoFuncao() . '<br>Carga Horária: ' . $funcionario->getCargaHoraria();
                }
                echo '<a href="funcionario.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'alterar_funcionario':
                $matricula = (int)$_POST['matricula_pesquisa_alteracao'];
                $qualificacao = $_POST['qualificacao_alteracao'] ?? '';
                $descricao_funcao = $_POST['descricao_funcao_alteracao'] ?? '';
                $carga_horaria = $_POST['carga_horaria_alteracao'] ?? '';
                if ($armazenamento->alteraFuncionario($matricula, $qualificacao, $descricao_funcao, $carga_horaria) === false) {
                    echo '<h3>Funcionário não encontrado! Matrícula não correspondente.</h3><br>';
                } else {
                    echo '<h3>Funcionário alterado com sucesso!</h3><br><h4>Consulte para ver as mudanças.</h4><br>';
                }
                echo '<a href="funcionario.html"><h3>Voltar ao menu</h3></a>';
                break;
            
            case 'remover_funcionario':
                $matricula = (int)$_POST['matricula_remocao'];
                if ($armazenamento->removeFuncionario($matricula) === false) {
                    echo '<h3>Funcionário não encontrado! Impossível remover.</h3><br>';
                } else {
                    echo '<h3>Funcionário removido com sucesso!</h3><br>';
                }
                echo '<a href="funcionario.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'cadastrar_animal':
                $animal = $armazenamento->cadastraAnimal(
                    $_POST['nome_cadastro'],
                    $_POST['especie_cadastro'],
                    (float)$_POST['peso_cadastro'],
                    (float)$_POST['altura_cadastro'],
                    $_POST['sexo_cadastro']
                );
                if ($animal === null) {
                    echo '<h3>Animal já existe!</h3><br>';
                } else {
                    echo '<h3>Animal cadastrado com sucesso!</h3><br>';
                }
                echo '<a href="animal.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'consultar_animal':
                $ID = (int)$_POST['ID_consulta'];
                $animal = $armazenamento->consultaAnimal($ID);
                if ($animal === null) {
                    echo '<h3>Animal não encontrado! ID Inválido.</h3><br>';
                } else {
                    echo '<h3>Animal encontrado:</h3><br>Nome: ' . htmlspecialchars($animal->getNome(), ENT_QUOTES, 'UTF-8') . 
                    '<br>Espécie: ' . htmlspecialchars($animal->getEspecie(), ENT_QUOTES, 'UTF-8') . '<br>Peso: ' . $animal->getPeso() .
                    '<br>Altura: ' . $animal->getAltura() . '<br>Sexo: ' . $animal->getSexo();
                }
                echo '<a href="animal.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'alterar_animal':
                $ID = (int)$_POST['ID_pesquisa_alteracao'];
                $nome = $_POST['nome_alteracao'] ?? '';
                $peso = $_POST['peso_alteracao'] ?? '';
                $altura = $_POST['altura_alteracao'] ?? '';
                if ($armazenamento->alteraAnimal($ID, $nome, $peso, $altura) === false) {
                    echo '<h3>Animal não encontrado! ID Inválido.</h3><br>';
                } else {
                    echo '<h3>Animal alterado com sucesso!</h3><br><h4>Consulte para ver as mudanças.</h4><br>';
                }
                echo '<a href="animal.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'remover_animal':
                $ID = (int)$_POST['ID_pesquisa_remocao'];
                if ($armazenamento->removeAnimal($ID) === false) {
                    echo '<h3>Animal não encontrado! Impossível remover.</h3><br>';
                } else {
                    echo '<h3>Animal removido com sucesso!</h3><br>';
                }
                echo '<a href="animal.html"><h3>Voltar ao menu</h3></a>';
                break;
            
            case 'cadastrar_atendimento':
                $codigo = (int)$_POST['codigo_cadastro'];
                $data = $_POST['data_atendimento'];
                $cpf_cliente = $_POST['cliente_cadastro'];
                $id_animal = (int)$_POST['animal_cadastro'];
                $matricula_funcionario = (int)$_POST['funcionario_cadastro'];

                $cliente = $armazenamento->consultaCliente($cpf_cliente);
                $animal = $armazenamento->consultaAnimal($id_animal);
                $funcionario = $armazenamento->consultaFuncionario($matricula_funcionario);

                if ($cliente === null || $animal === null || $funcionario === null) {
                    echo '<h3>Cliente, animal ou funcionário não encontrado!</h3><br>';
                } else {
                    $atendimento = $armazenamento->cadastraAtendimento($codigo, $data, $cliente, $animal, $funcionario);
                    if ($atendimento === null) {
                        echo '<h3>Já existe um atendimento com esse código!</h3><br>';
                    } else {
                        echo '<h3>Atendimento cadastrado com sucesso!</h3><br>';
                    }
                }
                echo '<a href="atendimento.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'consultar_atendimento':
                $codigo = (int)$_POST['codigo_consulta'];
                $atendimento = $armazenamento->consultaAtendimento($codigo);
                if ($atendimento === null) {
                    echo '<h3>Atendimento não encontrado.</h3><br>';
                } else {
                    echo '<h3>Atendimento encontrado!</h3><br>';
                    echo 'Código: ' . $atendimento->getCodigo() .
                    '<br>Data: ' . htmlspecialchars($atendimento->getData(), ENT_QUOTES, 'UTF-8') . '<br>Cliente: ' .
                    htmlspecialchars($atendimento->getCliente()->getNome(), ENT_QUOTES, 'UTF-8') . '<br>Animal: ' .
                    htmlspecialchars($atendimento->getAnimal()->getNome(), ENT_QUOTES, 'UTF-8') . '<br>Funcionário: ' .
                    htmlspecialchars($atendimento->getFuncionario()->getNome(), ENT_QUOTES, 'UTF-8') . '<br>';
                }
                echo '<a href="atendimento.html"><h3>Voltar ao menu</h3></a>';
                break;
            
            // Alterar atendimento, verificando se o cliente, animal e funcionário existem antes de alterar
            case 'alterar_atendimento':
                $codigo = (int)$_POST['codigo_pesquisa_alteracao'];
                $data = $_POST['data_atendimento_alteracao'] ?? '';
                $cpf_cliente = $_POST['cliente_alteracao'] ?? '';
                $id_animal = $_POST['animal_alteracao'] ?? '';
                $matricula_funcionario = $_POST['funcionario_alteracao'] ?? '';

                $cliente = '';
                $animal = '';
                $funcionario = '';
                $erro = false;
                if ($cpf_cliente !== null) {
                    if ($cpf_cliente !== '') {
                        $cliente = $armazenamento->consultaCliente($cpf_cliente);
                        if ($cliente === null) {
                            $erro = true;
                        }
                    }
                }
                if ($id_animal !== null) {
                    if ($id_animal !== '') {
                        $animal = $armazenamento->consultaAnimal((int)$id_animal);
                        if ($animal === null) {
                            $erro = true;
                        }
                    }
                }
                if ($matricula_funcionario !== null) {
                    if ($matricula_funcionario !== '') {
                        $funcionario = $armazenamento->consultaFuncionario((int)$matricula_funcionario);
                        if ($funcionario === null) {
                            $erro = true;
                        }
                    }
                }
                if ($erro === true) {
                    echo '<h3>Cliente, animal ou funcionário informado não existe!</h3><br>';
                } else {
                    if (($armazenamento->alteraAtendimento($codigo, $data, $cliente, $animal, $funcionario)) === false) {
                        echo '<h3>Atendimento não encontrado! Código não correspondente.</h3><br>';
                    } else {
                        echo '<h3>Atendimento alterado com sucesso!</h3><br><h4>Consulte para ver as mudanças.</h4><br>';
                    }
                }
                echo '<a href="atendimento.html"><h3>Voltar ao menu</h3></a>';
                break;

            case 'remover_atendimento':
                $codigo = (int)$_POST['codigo_remocao'];
                if ($armazenamento->removeAtendimento($codigo) === false) {
                    echo '<h3>Atendimento não encontrado! Impossível remover.</h3><br>';
                } else {
                    echo '<h3>Atendimento removido com sucesso!</h3><br>';
                }
                echo '<a href="atendimento.html"><h3>Voltar ao menu</h3></a>';
                break;

            default: // Caso a ação não seja reconhecida, lança uma exceção
                throw new Exception('Ação inválida.');
        }

    }
} catch (Throwable $erro) { // Captura qualquer erro ou exceção e exibe a mensagem de erro
    echo htmlspecialchars($erro->getMessage(), ENT_QUOTES, 'UTF-8');
}

?>