# Desafio Técnico: API de Gestão Hoteleira (Nível Pleno)

Bem-vindo ao desafio técnico da Focomultimídia! Este teste avalia sua visão de sistema em larga escala, segurança e tratamento de regras de negócio complexas.

## 📌 O Cenário
Você deve criar um sistema para gerenciar quartos e reservas. Os dados iniciais estão fornecidos em arquivos XML na pasta `database/`.

## 🚀 Requisitos do Desafio

1. **Rotas de Importação:** Implementar a carga dos XMLs API. As rotas devem ser capazes de receber os dados dos arquivos `hotels.xml`, `rooms.xml`, `rates.xml` e `reservations.xml`.
2. **Importação Assíncrona:** - A leitura e processamento dos arquivos XML deve ser feita via **Filas (Queues/Jobs)** utilizando Redis ou Database, visando performance em grandes volumes.
3. **Segurança e RBAC:** - Implementar autenticação via JWT ou Sanctum.
   - Criar níveis de acesso: um "Gerente de Hotel" só pode ver e gerenciar reservas do seu próprio hotel.
4. **Motor de Preços Dinâmico:** - O valor total da reserva deve ser calculado dinamicamente considerando o valor de cada `rate`.
5. **Regra de Disponibilidade:** - O sistema **não deve permitir** que um quarto seja reservado se ele já possuir uma reserva ativa no período solicitado (Check-in/Check-out).
6. **Logging:** - Implementar logs estruturados para rastreio de erros em transações de reserva.
7. **Testes e Qualidade:** - Alta cobertura de testes e documentação completa da API via Swagger.

## 🛠️ Tecnologias
- PHP 8.x + Laravel.
- Redis (para filas).
- Autenticação (JWT ou Sanctum).
- Dockerizado.
- PHPUnit ou Pest.

## 📝 Critérios de Avaliação
- Estratégia de escalabilidade (uso de filas).
- Rigor na segurança e permissões.
- Tratamento de exceções e resiliência do sistema.
- Separação de responsabilidades (Arquitetura).

<h1 id="links">Links uteis</h1>

- https://www.php.net/manual/pt_BR/index.php
- https://laravel.com/
- https://lumen.laravel.com/docs/10.x
- https://swagger.io/
- https://phpunit.de/

<h1 id="reference">Referência</h1>

<ol>
  <li id="api">REDHAT. O que é uma API? 2021. Disponível em: https://www.redhat.com/pt-br/topics/api/what-are-application-programming-interfaces.</li>
  <li id="json">JSON. introdução ao JSON. 2021. Disponível em: http://www.json.org/json-pt.html.</li>
  <li id="xml">ALMEIDA, M. B. Uma introdução ao xml, sua utilização na internet e alguns conceitos complementares. Ciência da informação, SciELO Brasil, v. 31, p. 5–13, 2002.</li>
</ol>

<center>

## Considerem o prazo de 5 dias a partir do recebimento do desafio. Boa sorte!