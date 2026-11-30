<?php

header('Content-Type: text/html; charset=utf-8');

class Cliente {
    private string $nome;
    private string $telefone;
    private string $email;
    private string $RG;
    private string $CPF;

    public function __construct(string $nome, string $email, string $telefone, string $RG, string $CPF) {
        $this->nome = $nome;
        $this->email = $email;
        $this->telefone = $telefone;
        $this->RG = $RG;
        $this->CPF = $CPF;
        
    }

    public function setTelefone(string $telefone) {
        $this->telefone = $telefone;
    }

    public function setEmail(string $email) {
        $this->email = $email;
    }

    public function getNome(): string {
        return $this->nome;
    }

    public function getCPF(): string {
        return $this->CPF;
    }

    public function getTelefone(): string {
        return $this->telefone;
    }

    public function getEmail(): string {
        return $this->email;
    }

    public function getRG(): string {
        return $this->RG;
    }

    public function toArray(): array {
        return [
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'RG' => $this->RG,
            'CPF' => $this->CPF
        ];
    }

}

class Funcionario {
    private string $nome;
    private int $matricula;
    private string $qualificacao;
    private string $descricao_funcao;
    private int $carga_horaria;

    public function __construct(string $nome, int $matricula, string $qualificacao, string $descricao_funcao, int $carga_horaria) {
        $this->nome = $nome;
        $this->matricula = $matricula;
        $this->qualificacao = $qualificacao;
        $this->descricao_funcao = $descricao_funcao;
        $this->carga_horaria = $carga_horaria;

    }

    public function getNome(): string {
        return $this->nome;
    }

    public function getMatricula(): int {
        return $this->matricula;
    }

    public function getQualificacao(): string {
        return $this->qualificacao;
    }

    public function getDescricaoFuncao(): string {
        return $this->descricao_funcao;
    }

    public function getCargaHoraria(): int {
        return $this->carga_horaria;
    }

    public function setQualificacao(string $qualificacao) {
        $this->qualificacao = $qualificacao;
    }

    public function setDescricaoFuncao(string $descricao_funcao) {
        $this->descricao_funcao = $descricao_funcao;
    }

    public function setCargaHoraria(int $carga_horaria) {
        $this->carga_horaria = $carga_horaria;
    }

    public function toArray(): array {
        return [
            'nome' => $this->nome,
            'matricula' => $this->matricula,
            'qualificacao' => $this->qualificacao,
            'descricao_funcao' => $this->descricao_funcao,
            'carga_horaria' => $this->carga_horaria
        ];
    }

}

class Animal {
    /* Como animal não tem um identificador natural, cria-se um ID 
    único para cada um e o atualiza a cada novo animal criado */
    private static int $proximoID = 1;
    private int $ID;
    private string $nome;
    private string $especie;
    private float $peso;
    private float $altura;
    private string $sexo;

    public function __construct(string $nome, string $especie, float $peso, float $altura, string $sexo) {
        $this->nome = $nome;
        $this->especie = $especie;
        $this->peso = $peso;
        $this->altura = $altura;
        $this->sexo = $sexo;
        $this->ID = self::$proximoID++;
    }

    public static function atualizaProxID(int $novoID) {
        if ($novoID >= self::$proximoID) {
            self::$proximoID = $novoID + 1;
        }
    }

    public function setID(int $id) {
        $this->ID = $id;
        if ($id >= self::$proximoID) {
            self::$proximoID = $id + 1;
        }
    }

    public function setNome(string $nome) {
        $this->nome = $nome;
    }

    public function setAltura(float $altura) {
        $this->altura = $altura;
    }

    public function setPeso(float $peso) {
        $this->peso = $peso;
    }

    public function getNome(): string {
        return $this->nome;
    }

    public function getID(): int {
        return $this->ID;
    }

    public function getEspecie(): string {
        return $this->especie;
    }

    public function getPeso(): float {
        return $this->peso;
    }

    public function getAltura(): float {
        return $this->altura;
    }

    public function getSexo(): string {
        return $this->sexo;
    }

    public function toArray(): array {
        return [
            'ID' => $this->ID,
            'nome' => $this->nome,
            'especie' => $this->especie,
            'peso' => $this->peso,
            'altura' => $this->altura,
            'sexo' => $this->sexo
        ];
    }

}

class Atendimento {
    private int $codigo;
    private string $data;
    private Cliente $cliente;
    private Animal $animal;
    private Funcionario $funcionario;
    

    public function __construct(int $codigo, string $data, Cliente $cliente, Animal $animal, Funcionario $funcionario) {
        $this->codigo = $codigo;
        $this->data = $data;
        $this->cliente = $cliente;
        $this->animal = $animal;
        $this->funcionario = $funcionario;
        
    }

    public function setData(string $data) {
        $this->data = $data;
    }

    public function setCliente(Cliente $cliente) {
        $this->cliente = $cliente;
    }

    public function setFuncionario(Funcionario $funcionario) {
        $this->funcionario = $funcionario;
    }

    public function setAnimal(Animal $animal) {
        $this->animal = $animal;
    }

    public function getCodigo(): int {
        return $this->codigo;
    }

    public function getCliente(): Cliente {
        return $this->cliente;
    }

    public function getFuncionario(): Funcionario {
        return $this->funcionario;
    }

    public function getAnimal(): Animal {
        return $this->animal;
    }

    public function getData(): string {
        return $this->data;
    }
    
    public function toArray(): array {
        return [
            'codigo' => $this->codigo,
            'data' => $this->data,
            // Referencia aos identificadores de cada objeto relacionado ao atendimento
            'cliente' => ['CPF' => $this->cliente->getCPF()],
            'animal' => ['ID' => $this->animal->getID()],
            'funcionario' => ['matricula' => $this->funcionario->getMatricula()]
        ];
    }

}
