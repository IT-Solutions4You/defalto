<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'LBL_CONVERSIONS' => 'Conversões',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Defina como os itens são copiados quando um documento é criado a partir de outro. A ação pode ser ocultada. A janela modal permite ao usuário revisar os itens e os campos indicados do novo documento antes de criá-lo.',
    'LBL_CONVERSION' => 'Conversão',
    'LBL_CONVERSION_USE_MODAL' => 'Revisar na janela modal',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Campos de item editáveis',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Campos do novo documento',
    'LBL_NO_CONVERSIONS' => 'Nenhuma conversão registrada.',
    'LBL_CONVERSION_MAPPING' => 'Mapeamento de campos',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Editar',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Mapeamento de campos: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Campos com o mesmo nome são copiados automaticamente. Adicione uma linha para copiar outro campo ou escolha "Não copiado" para deixar o campo vazio no novo documento.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Para %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'De %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Adicionar mapeamento',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Não copiado',
    'LBL_PRODUCT_BLOCK' => 'Bloco de produtos',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Tipo de bloco de produtos',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Bloco de produtos padrão',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Os itens são adicionados e editados na visualização de detalhes do registro, com todos os campos do item, descontos, impostos e tabelas de preços.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Bloco de produtos simplificado',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Os itens são adicionados e editados na visualização de edição do registro. Somente nome do item, quantidade, unidade, preço e total são exibidos; a visualização de detalhes é somente leitura.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'O bloco de produtos simplificado tem colunas fixas, portanto os campos dos itens não podem ser alterados enquanto ele estiver ativo. Mude para o bloco de produtos padrão para alterá-los.',
    'LBL_DISCOUNTS' => 'Descontos',
    'LBL_DISCOUNT_MODULES' => 'Documentos com descontos automáticos',
    'LBL_DISCOUNT_HELP' => 'Os percentuais são definidos nos registros dos módulos Descontos e Exceções de desconto, atribuídos às organizações. Os descontos automáticos são sugeridos para novos itens e produtos alterados; os documentos salvos só mudam após um recálculo.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Configurações de desconto inválidas.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Status bloqueados',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'O documento não tem campo de status.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Em um status bloqueado, os descontos automáticos dos itens existentes não são recalculados: o documento não tem o botão Recalcular descontos automáticos e uma mudança de conta não oferece o recálculo. Os novos itens continuam recebendo o desconto automático.',
    'LBL_ROLE_LIMITS' => 'Limites por função',
    'LBL_ROLE_LIMITS_HELP' => 'Limite próprio: o desconto que um usuário da função concede sem aprovação. Aprova até: o desconto que um usuário da função aprova para usuários das funções inferiores. Uma solicitação vai para a função superior mais próxima do solicitante que aprova todos os itens acima do limite e tem um usuário ativo; se não houver, decidem os aprovadores da regra de aprovação. Uma função sem configuração própria a herda da função superior.',
    'LBL_ROLE' => 'Função',
    'LBL_ROLE_OWN_LIMIT' => 'Limite próprio',
    'LBL_ROLE_APPROVE_LIMIT' => 'Aprova até',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Configuração',
    'LBL_ROLE_OWN_NONE' => 'Somente desconto automático',
    'LBL_ROLE_OWN_MATRIX' => 'Desconto máximo',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Desconto máximo +',
    'LBL_ROLE_APPROVE_NO' => 'Não aprova',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Desconto máximo +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Sem limite',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'p.p.',
    'LBL_ROLE_OWN_SETTINGS' => 'Configuração própria',
    'LBL_ROLE_RESET' => 'Herdar da função superior',
    'LBL_ROLE_INHERITS_FROM' => 'herda de %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'herda da função superior após salvar',
    'LBL_ROLE_DEFAULT' => 'padrão (desconto máximo, não aprova)',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Configurações de conversão salvas',
    'JS_PRODUCT_BLOCK_SAVED' => 'Configuração do bloco de produtos salva',
    'JS_DISCOUNTS_SAVED' => 'Configurações de desconto salvas',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Informe uma porcentagem entre 0 e 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Limites por função salvos',
];
