# Enviar Ficha

Enviar um dos personagens da sua crônica para visitar ou se mudar para outra crônica, e os controles de toda visita aberta. Um personagem em visita nunca está longe da sua própria crônica - ele continua ativo aqui o tempo todo, e pode estar ativo em qualquer número de outras crônicas ao mesmo tempo, uma visita por anfitriã.

## Quem pode usar

Só os Narradores (HST e AST). Um jogador nunca vê este painel, nem no próprio personagem - transferir é um acordo de Narrador para Narrador nas duas pontas. Um jogador ainda pode levar o próprio personagem a outra crônica sem a ajuda de um Narrador de quem envia - veja [Enviar um Arquivo do Grapevine](send-grapevine-file.md) - mas aceitar qualquer um dos dois tipos de chegada exige a mesma posição de Narrador, na página Importar - veja abaixo.

## Como chegar lá

Ficha do Personagem → escolha **Enviar Ficha** na lista de ações e clique em **Ir**. Aceitar um personagem que outra pessoa enviou a você é um passo à parte, na página Importar - veja [Importar](import.md) → Aguardando Revisão.

## A tela

O que você vê aqui depende de este personagem ter visitas abertas e de qual lado.

### Enviando (este personagem é seu)

- Cada visita de saída aberta deste personagem lista a sua própria linha de status e os seus próprios controles - um personagem pode ter qualquer número abertas ao mesmo tempo, uma por anfitriã.
  - **oferecida** (enviada, ainda não recolhida pela anfitriã): **Cancelar transferência**.
  - **visitando** (a anfitriã aceitou): uma linha de status que nomeia a crônica anfitriã e se é mantida atualizada, **Manter atualizado: ativado**/**Manter atualizado: desativado**, e **Encerrar visita**.
  - A linha de status de uma visita mantida atualizada também mostra quando entregou pela última vez, ou "não é possível contatá-la" depois que um dia passa sem nada confirmado.
- **Baixar documento de transferência** - o arquivo de intercâmbio que o envio mais recente produziu, a qualquer momento em que houver um disponível.
- Um formulário **Iniciar Transferência** fica sempre aberto abaixo da lista, para você poder enviar este mesmo personagem a outra anfitriã a qualquer momento, mesmo com outras visitas já abertas.

### Visitando (este personagem chegou aqui vindo de outra crônica)

- Uma linha de status que nomeia a crônica de origem, quando a visita começou e se é mantida atualizada - ou "não é possível contatá-la" depois que um dia passa sem nada confirmado.
- **Pedir para manter atualizado**, se nenhum dos lados pediu - os próprios Narradores da origem concordam a partir daqui ou da cópia deles, seja qual for o lado que pede.
- Depois que a origem pediu: **Aceitar manter atualizado**. Depois de aceito: **Desativar manter atualizado**, que avisa a origem também.
- Uma visita mantida atualizada também mostra **Compartilhar uma nota com a crônica de origem** (uma mensagem de texto livre, sem efeito na ficha - veja [Tarefas comuns](#enviar-uma-nota-de-texto-livre-para-casa) abaixo) e um **Histórico de atualizações**, que lista quando uma atualização da ficha chegou por último e o que mudou.
- Enquanto **visitando**: **Mandar para casa** e **Manter permanentemente** - numa crônica que [só recebe visitas](chronicle-setup.md), só **Mandar para casa**.

Um aviso "Também ativo em ..." aparece acima do cabeçalho do personagem sempre que ele tem uma visita aberta em outro lugar, esteja este painel aberto ou não; um personagem visitante hospedado localmente recebe no lugar o seu próprio aviso "Visitando de ...". A lista de personagens traz o mesmo sinal como um selo no nome do personagem - "Também ativo em outro lugar", ou "Não é possível contatar uma visita" depois que uma ficou em silêncio.

## Tarefas comuns

### Enviar um personagem a outra crônica

1. Abra a Ficha do personagem, escolha **Enviar Ficha** e clique em **Ir**.
2. Preencha **URL do site anfitrião** e **Slug da crônica anfitriã** se souber, ou deixe os dois em branco para só baixar o arquivo.
3. Marque **Manter atualizado** se a cópia da anfitriã deve acompanhar esta conforme você muda o personagem. Uma crônica que [só recebe visitas](chronicle-setup.md) exige isso.
4. Clique em **Iniciar Transferência**.
5. Se você deixou os campos da anfitriã em branco, clique em **Baixar documento de transferência** e envie o arquivo à outra crônica você mesmo.

### Cancelar uma visita que você ainda não enviou

1. Abra **Enviar Ficha** enquanto a visita ainda está **oferecida**.
2. Clique em **Cancelar transferência**.

### Aceitar um personagem que outra crônica enviou a você

1. Vá a **Importar**. Uma oferta em espera aparece em **Aguardando Revisão**.
2. Clique em **Revisar**. Tome todas as decisões que a prévia pede, igual a revisar um arquivo enviado - um personagem que já está aqui com a mesma identidade mostra o que mudou.
3. Clique em **Aceitar Transferência**.

### Manter um personagem visitante atualizado

1. No painel **Enviar Ficha** de qualquer um dos lados, enquanto a visita está **visitando**, clique em **Manter atualizado: ativado** (origem) ou **Pedir para manter atualizado** (anfitriã).
2. O outro lado vê o pedido e clica em **Aceitar manter atualizado**.
3. Daí em diante, qualquer mudança feita no personagem em casa chega à anfitriã sozinha em poucos minutos, e o painel da própria anfitriã mostra quando entregou pela última vez. Qualquer um dos lados pode desligar de novo, o que avisa o outro.

### Enviar uma nota de texto livre para casa

1. No painel **Enviar Ficha** da própria anfitriã, com uma visita mantida atualizada combinada dos dois lados, digite em **Compartilhar uma nota com a crônica de origem** e clique em **Enviar nota**.
2. A nota chega à origem como uma mudança pendente - só para Narradores, sem efeito na ficha - para um Narrador de lá aprovar ou recusar na Fila de Aprovação.

### Encerrar uma visita

1. Abra **Enviar Ficha** na ficha do personagem visitante (ou ache-o em Aguardando Revisão).
2. Clique em **Mandar para casa** para encerrar a visita e deixar o personagem voltar, ou em **Manter permanentemente** para torná-lo seu de vez.

### Mandar um personagem visitante de volta para casa

1. Depois de clicar em **Mandar para casa**, abra de novo o painel **Enviar Ficha** do próprio personagem - o formulário **Iniciar Transferência** está sempre lá, haja ou não outra visita aberta.
2. Preencha o site e o slug da crônica de origem original (ou deixe os dois em branco para baixar e enviar o arquivo você mesmo) e clique em **Iniciar Transferência**.
3. A crônica de origem o revisa como qualquer outra transferência recebida, e aceitá-la encerra o registro dela de o personagem ter estado fora.

## O que saber

- **Os dois lados aprovam.** Enviar é a sua própria aprovação do lado de origem. Nada é adicionado à outra crônica até um dos Narradores de lá revisar a oferta e aceitá-la - não há aceitação automática, não importa quem envia.
- **Uma visita nunca tira o personagem.** Ele continua ativo na sua própria crônica o tempo todo em que uma visita está aberta em outro lugar - pode estar ativo em qualquer número de crônicas ao mesmo tempo, uma visita por anfitriã.
- **Manter atualizado exige os dois lados.** Qualquer um pode pedir; a visita só começa a sincronizar de verdade depois que o outro lado concorda. Desligar, de qualquer lado, avisa o outro e para na hora.
- **Uma crônica que só recebe visitas nunca fica com um visitante.** Ela só aceita uma visita mantida atualizada com a origem: o lado de origem é avisado para marcar **Manter atualizado** e enviar de novo, e aceitar uma oferta já concorda em manter atualizado. **Manter permanentemente** é recusado lá, e quando a origem libera o personagem a visita simplesmente termina e o personagem volta para casa. Se manter atualizado for desligado, de qualquer lado, a cópia da anfitriã fica somente leitura para todos até ser ligado de novo ou a visita terminar.
- **As edições de uma anfitriã mantida atualizada não chegam direto.** Enquanto uma visita é mantida atualizada e combinada, a cópia da anfitriã é somente leitura para um jogador de lá - a mudança ou prêmio de XP de um Narrador ainda passa, mas é encaminhada à origem como uma mudança pendente em vez de aplicada localmente. A nota de texto livre de uma anfitriã funciona do mesmo jeito.
- **Um personagem que volta mostra o que mudou.** Quando um personagem volta a uma crônica que já guarda uma cópia dele, a revisão lista o que é diferente - detalhes, totais de experiência e todo traço adicionado, removido ou mudado - para você saber o que aceitar vai fazer antes de fazê-lo.
- **Uma transferência leva a ficha, os itens e os locais - não tudo.** Equipamento e Locais se ligam ao catálogo da própria crônica receptora pelo nome; os favores ficam no histórico de importação do personagem em vez de recriados. Retratos, estilo da ficha, histórico de tramas e o registro de usos de antecedente não viajam.
- **Uma oferta sem dono expira.** Uma transferência que ninguém aceita ou confirma - de qualquer lado - expira em 60 dias, e o código de verificação dela deixa de funcionar junto.
- **Alguns tipos de criatura não podem viajar.** Um tipo de criatura sem equivalente no Grapevine - um que um administrador adicionou a esta instalação sem formato de exportação correspondente - não pode ser exportado, transferido nem receber código de verificação.
- **Enviar um personagem avisa o outro lado por e-mail.** Os HSTs e ASTs da crônica receptora recebem um e-mail no instante em que uma oferta chega, para ela não ficar sem ser vista.
- **Excluir um personagem encerra as transferências dele.** Toda oferta ainda em espera não pode ser aceita depois, e toda visita aberta termina.
- **Uma anfitriã que se renomeia não quebra uma visita aberta.** O registro da origem se atualiza sozinho para o novo nome na próxima vez que algo passar entre os dois lados.

## Solução de problemas

- **"Este personagem já tem uma transferência de saída em aberto."** Ele já tem uma visita aberta a essa mesma anfitriã - termine-a ou cancele-a antes de enviar para lá de novo. Uma visita a uma anfitriã *diferente* não é afetada; qualquer número pode estar aberto ao mesmo tempo.
- **"[Crônica] só recebe visitas mantidas atualizadas com a origem. Marque Manter atualizado e envie de novo."** A anfitriã só recebe visitas. Clique em **Cancelar transferência** na oferta que foi recusada, marque **Manter atualizado** no formulário **Iniciar Transferência** e envie de novo.
- **"O tipo de criatura deste personagem não tem equivalente no Grapevine, então ele não pode ser exportado ou transferido."** Este tipo de criatura não tem formato de exportação correspondente. Nada pode ser feito daqui.
- **A anfitriã nunca confirmou nada.** O documento baixa de qualquer modo, então você ainda pode enviá-lo você mesmo - o site da anfitriã pode estar fora de alcance, ou a transferência pode estar esperando os Narradores dela em Aguardando Revisão.
- **Aceitar Transferência não clica.** A revisão ainda tem decisões pendentes - a contagem necessária é mostrada; tome cada uma primeiro.
- **"Não é possível contatá-la" numa visita mantida atualizada.** Um dia inteiro passou sem entrega ou recebimento confirmado - o outro site pode estar fora do ar, ou realmente fora de alcance. Some sozinho na próxima vez que uma atualização passar; nada precisa ser feito daqui.
- **Uma nota não foi a lugar nenhum.** Compartilhar uma nota exige uma visita mantida atualizada combinada dos dois lados - em silêncio não faz nada em caso contrário, em vez de dar erro.
- **Não vejo este painel de jeito nenhum.** Ele é só para Narradores, e só aparece numa ficha que você pode gerenciar.

## Relacionados

- [Ficha de Personagem](character-sheet.md)
- [Importar](import.md)
- [Fila de Aprovação](approval-queue.md)
- [Enviar um Arquivo do Grapevine](send-grapevine-file.md)
- [Verificar Personagem](verify.md)
- [Importar/Exportar do Grapevine](grapevine.md)
- [Guia do Narrador](../st-guide.md#5-importando-do-grapevine)
