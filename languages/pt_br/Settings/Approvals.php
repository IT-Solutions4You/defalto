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
    'Approvals' => 'Aprovações',
    'LBL_APPROVALS' => 'Aprovações',
    'LBL_APPROVALS_DESCRIPTION' => 'Aprovação de orçamentos, pedidos e faturas antes do envio',
    'LBL_APPROVALS_INTRO' => 'Defina para cada módulo quais documentos precisam de aprovação, quem os aprova e o que fica indisponível até a aprovação.',
    'LBL_MODULE' => 'Módulo',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Ativo',
    'LBL_INACTIVE' => 'Inativo',
    'LBL_EDIT' => 'Editar',
    'LBL_SAVE' => 'Salvar',
    'LBL_CANCEL' => 'Cancelar',
    'LBL_HOW_IT_WORKS' => 'Como funciona',
    'LBL_HOW_IT_WORKS_1' => 'O usuário prepara o documento; enquanto ele não for aprovado, as ações selecionadas para “Não aprovado” (por exemplo PDF, e-mail, criação de um pedido) ficam indisponíveis.',
    'LBL_HOW_IT_WORKS_2' => 'Quando o documento passa para um status que inicia a aprovação, a verificação é executada. Se estiver dentro da regra, o documento é aprovado automaticamente.',
    'LBL_HOW_IT_WORKS_3' => 'Caso contrário, é criada uma solicitação de aprovação e os aprovadores recebem um e-mail. Eles a aprovam ou rejeitam pelo botão no detalhe do documento.',
    'LBL_HOW_IT_WORKS_4' => 'Uma alteração de itens, preços, moeda ou parceiro após a aprovação a cancela, e o documento é verificado novamente.',
    'LBL_SECTION_BASIC' => 'Configurações básicas',
    'LBL_RULE_ACTIVE' => 'As aprovações estão ativas para este módulo',
    'LBL_VALID_FROM' => 'Aplica-se a registros criados a partir de',
    'LBL_VALID_FROM_INFO' => 'Registros mais antigos não são verificados, então documentos já enviados continuam funcionando.',
    'LBL_APPROVERS' => 'Aprovadores',
    'LBL_APPROVERS_INFO' => 'Qualquer um dos usuários selecionados pode aprovar. Administradores só aprovam se estiverem selecionados.',
    'LBL_NOTIFY' => 'Enviar e-mails sobre solicitações e decisões',
    'LBL_SECTION_STATUS' => 'Valores de status',
    'LBL_SECTION_STATUS_INFO' => 'A aprovação segue o status do registro. Um registro em um status que exige aprovação e sem uma aprovação válida é verificado ao ser salvo.',
    'LBL_STATUS_FIELD' => 'Campo de status',
    'LBL_TRIGGER_VALUES' => 'Status que inicia a aprovação',
    'LBL_TRIGGER_VALUES_INFO' => 'Um registro aprovado automaticamente neste status passa para o status após a aprovação.',
    'LBL_REQUIRED_VALUES' => 'Outros status que exigem aprovação',
    'LBL_REQUIRED_VALUES_INFO' => 'Por exemplo “Enviado”, “Aceito”. Abrange cópias, importações e alterações diretas de status. Os status de início, de espera e após a aprovação são adicionados automaticamente.',
    'LBL_PENDING_VALUE' => 'Status durante a espera',
    'LBL_PENDING_VALUE_INFO' => 'Definido quando uma solicitação é criada.',
    'LBL_APPROVED_VALUE' => 'Status após a aprovação',
    'LBL_APPROVED_VALUE_INFO' => 'Definido quando a solicitação é aprovada.',
    'LBL_REJECTED_VALUE' => 'Status após a rejeição',
    'LBL_REJECTED_VALUE_INFO' => 'Definido quando a solicitação é rejeitada ou retirada; o registro volta para a preparação. Obrigatório.',
    'LBL_KEEP_STATUS' => 'Manter o status',
    'LBL_SECTION_CHECK' => 'Quando a aprovação é necessária',
    'LBL_CHECK' => 'Verificação',
    'LBL_CHECK_INFO' => 'Se a aprovação não for necessária, o registro é aprovado automaticamente.',
    'LBL_CHECK_ALWAYS' => 'Sempre',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Desconto de item acima do limite',
    'LBL_ITEM_DISCOUNT_INFO' => 'O desconto de um item é comparado com o preço de tabela do produto; inclui um preço unitário reduzido e o desconto geral.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'O limite de um item é o desconto máximo (% máx.) da sua célula na matriz de descontos; uma exceção ou promoção com desconto maior o eleva. Um item sem máximo e sem exceção não é verificado, e documentos de módulos sem descontos automáticos não são verificados.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Definir os limites na matriz de descontos',
    'LBL_ZERO_PRICE_INFO' => 'Produtos sem preço de tabela (preço sob consulta) nunca são verificados.',
    'LBL_SECTION_RESTRICTIONS' => 'Indisponível nas fases de aprovação',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'As ações marcadas ficam indisponíveis para todos (inclusive administradores) na fase. As restrições são exibidas no detalhe do registro.',
    'LBL_ACTION' => 'Ação',
    'LBL_ERROR_STATUS_FIELD' => 'Selecione o campo de status.',
    'LBL_ERROR_REJECTED_VALUE' => 'Selecione o status após a rejeição; ele não pode exigir aprovação.',
    'LBL_INITIAL_VALUE' => 'Status de novos registros e cópias',
    'LBL_INITIAL_VALUE_INFO' => 'Um novo registro e uma cópia começam neste status; outro status não é oferecido nem salvo na criação.',
    'LBL_ANY_STATUS' => 'Qualquer status',
    'LBL_CONVERT_VALUES' => 'Criar outro documento somente no status',
    'LBL_CONVERT_VALUES_INFO' => 'Um registro aprovado só pode ser convertido em outro documento (ex.: um pedido) nestes status. Vazio = logo após a aprovação.',
    'LBL_SYSTEM_VALUES_INFO' => 'O status em espera e o status após a aprovação são definidos pelo processo de aprovação; os usuários não podem escolhê-los. Status que exigem aprovação só podem ser definidos quando o documento tem produtos.',
    'LBL_ERROR_INITIAL_VALUE' => 'O status de novos registros não deve exigir aprovação.',
    'LBL_ERROR_APPROVERS' => 'Selecione pelo menos um aprovador.',
];

$jsLanguageStrings = [];
