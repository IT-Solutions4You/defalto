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
    'LBL_DISCOUNT_FIELDS' => 'Campos da matriz',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Linhas – campo do produto',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Linhas – campo do serviço',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Colunas – campo da conta',
    'LBL_DISCOUNT_NO_FIELD' => 'Não usado',
    'LBL_DISCOUNT_MODULES' => 'Documentos com descontos automáticos',
    'LBL_DISCOUNT_MATRIX' => 'Matriz de descontos',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'Em cada célula:',
    'LBL_DISCOUNT_AUTO' => '% automático',
    'LBL_DISCOUNT_MAX' => '% máx.',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Item \\ Conta',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Outros / padrão',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Padrão',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'padrão',
    'LBL_DISCOUNT_SKIP_ROW' => 'Não aplicar',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Sem desconto automático nem verificação de limite para os itens desta linha',
    'LBL_DISCOUNT_SECTION_OFF' => 'Nenhum campo selecionado, os descontos automáticos não são usados nesta seção.',
    'LBL_DISCOUNT_HELP' => 'Linhas e colunas são os valores das listas de seleção escolhidas. Um produto, serviço ou conta com valor vazio ou sem linha ou coluna própria usa a linha ou coluna padrão. Uma célula vazia significa 0 %. O % máx. por enquanto é apenas salvo, será usado pela aprovação de descontos. Os descontos são propostos apenas para novos itens e produtos alterados, documentos salvos não são alterados.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Configurações de desconto inválidas.',
    'LBL_DISCOUNT_DOCUMENT' => 'Documento',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Status bloqueados',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'O documento não tem campo de status.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Em um status bloqueado, os descontos automáticos dos itens existentes não são recalculados: o documento não tem o botão Recalcular descontos automáticos e uma mudança de conta não oferece o recálculo. Os novos itens continuam recebendo o desconto automático.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Configurações de conversão salvas',
    'JS_PRODUCT_BLOCK_SAVED' => 'Configuração do bloco de produtos salva',
    'JS_DISCOUNTS_SAVED' => 'Configurações de desconto salvas',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Informe uma porcentagem entre 0 e 100.',
    'JS_DISCOUNT_MAX_LOWER' => 'O desconto máximo não pode ser menor que o desconto automático.',
];
