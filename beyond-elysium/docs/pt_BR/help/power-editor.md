# Poderes

O editor de uma seção de poderes em níveis da ficha de um personagem - catálogos em níveis como Disciplinas, Dons, Artes e Esferas, em que cada poder mantido tem um nível numerado ou, além da escada numerada, uma escolha de Ancião ou superior.

## Quem pode usar

Qualquer pessoa que edita um personagem vê isto dentro da visualização Editar - um jogador editando o próprio personagem, ou um Narrador editando qualquer personagem da crônica. Se você só pode visualizar o personagem, cada poder aqui aparece como uma lista simples somente leitura, sem controle de Adicionar, contador nem Remover. Veja o [Editor de Personagem](character-editor.md) para saber quem pode abrir a visualização Editar.

## Como chegar lá

Minha Crônica → visualização Editar, dentro de qualquer seção montada como lista de poderes em níveis (Disciplinas, Dons, Artes e afins, conforme o modelo da própria crônica).

## A tela

- **Adicionar poder…** - uma lista suspensa com busca de todo poder do catálogo desta seção que você ainda não tem. Digitar filtra a lista; onde a seção permite uma entrada personalizada, digitar um nome que não está na lista o adiciona, começando no nível 1. **Na Magia de Sangue**, escolher um poder não o adiciona na hora - uma lista suspensa de **Paradigma** aparece ao lado, com todo paradigma que esta seção oferece (os professores de verdade do próprio poder primeiro), e **Adicionar** fica desativado até você escolher um.
- **Adicionar um poder de Ancião ou superior…** - uma segunda lista suspensa, mostrada só depois que você tem algum nível de pelo menos uma família com escolhas além da escada numerada. Sempre uma escolha real do catálogo - nunca uma entrada personalizada digitada. A Magia de Sangue o controla do mesmo jeito que Adicionar poder - um paradigma antes de ser de fato adicionado.
- **O preço ao lado de cada poder.** Como jogador editando um personagem já salvo, as duas listas mostram o custo de cada opção à direita da linha, como a lista Nome de um traço (veja [Listas de Traços](trait-editor.md)): um poder no primeiro nível, uma escolha de Ancião no próprio nível. A Magia de Sangue não mostra nenhum, já que o paradigma vem primeiro. Um Narrador, e quem está criando um personagem novo, vê só os nomes.
- **Reordenar** - na Magia de Sangue, e em qualquer outra seção de poderes que a sua crônica configurou para deixar os jogadores escolherem a própria ordem. Coloca os seus poderes mantidos na ordem que você quiser em vez da ordem usual do catálogo - veja [Sua Própria Ordem](player-order.md).
- Cada poder mantido, uma linha:
  - O seu nome e um alternador **Listar cada nível** / **Usar contador** mais um destes:
    - **Contador** (o padrão) - botões **−** e **+** ao redor do nível atual.
    - **Lista de verificação** - uma caixa por degrau da escada desta seção, cada uma rotulada com o poder nomeado de verdade daquele degrau (por exemplo, "Presteza", "Rapidez" e assim por diante, em Celerity). Marcar uma caixa sobe o nível até aquele degrau; desmarcar uma o baixa para logo abaixo dele.
    A escada tem o mesmo tamanho para todo poder de uma seção - cinco degraus para Disciplinas, Arcanoi, Artes, Esferas e Reinos por igual - então o contador para no mesmo lugar em qualquer poder em que você esteja.
  - **Escolhas por nível** - quando o livro dá a um nível mais de um poder, uma lista sob a linha, para cada nível desses que você tem, diz qual deles você tem ali, por exemplo **Nível 1** em Protean: Eyes of the Beast, Dolphin's Unsight, Phocidaean Webbing ou Interred in the Earth. Ela abre no poder do próprio nível. Escolher outro não custa nada.
  - **Tradição** - um campo de texto livre com sugestões, para a tradição ou fonte do próprio poder. Um poder de Magia de Sangue adicionado antes de esta seção pedir uma logo de início mostra o texto "Escolher paradigma" até você definir uma - nunca obrigatório, já que a revisão de um Narrador é o que de fato confere.
  - **Remover** / **Desfazer** - marca o poder para remoção, ou o traz de volta.
  - Uma escolha de Ancião ou superior mostra a família e o nome do poder juntos (por exemplo, "Celerity: Precision") sem contador nem lista de verificação - só Remover/Desfazer, já que é uma única escolha nomeada, não um nível com classificação. Onde o nome de um poder importado é tudo o que o catálogo tem, ele aparece uma vez em vez de duas.
- **As suas escolhas de Ancião ou superior ficam numa lista própria abaixo dos poderes com classificação**, agrupadas sob um título por posto - Ancião, Mestre, Ascendido, Matusalém. Um posto em que você não tem nada simplesmente não aparece. De propósito, **não há contagem nem barra de progresso**: ter dois poderes de Mestre e nenhum de Ancião é perfeitamente legal, e nada aqui trata um posto como algo a preencher.

Numa tela estreita, Tradição e Remover/Desfazer passam para trás de um botão **Detalhes** que os abre num painel pequeno; o contador ou a lista de verificação continua na própria linha.

## Tarefas comuns

### Adicionar um poder novo

1. Abra a seção e use **Adicionar poder…**.
2. Escolha um nome na lista (ou digite um, onde permitido). **Na Magia de Sangue**, escolha um **Paradigma** e clique em **Adicionar** - ele fica desativado até você fazer isso.
3. Ele é adicionado no nível 1. Suba com o contador, ou troque para **Listar cada nível** e marque os degraus que você tem.

### Subir ou descer o nível de um poder

1. Ache a linha do poder.
2. Use o contador **−** / **+** dele, ou troque para **Listar cada nível** e marque ou desmarque um degrau.

### Escolher qual poder você tem em um nível

1. Ache a linha do poder. Um nível que oferece mais de um poder tem a sua própria lista sob a linha, chamada **Nível 1**, **Nível 2** e assim por diante.
2. Escolha o poder que você tem naquele nível. Escolher de novo o poder do próprio nível o devolve ao que era.
3. A alteração vai para o carrinho sem custo, como qualquer outra.

### Adicionar uma escolha de Ancião ou superior

1. Tenha algum nível da família a que ela pertence.
2. Use **Adicionar um poder de Ancião ou superior…** e escolha a opção. **Na Magia de Sangue**, escolha um **Paradigma** e clique em **Adicionar**.

### Definir a tradição de um poder

1. Ache a linha do poder (ou toque em **Detalhes** numa tela estreita).
2. Digite em **Tradição** - as sugestões aparecem enquanto você digita.

### Remover um poder

1. Ache a linha do poder (ou toque em **Detalhes** numa tela estreita).
2. Clique em **Remover**.
3. Para trazê-lo de volta antes de enviar, clique em **Desfazer**.

## O que saber

- **Poderes numerados se somam.** Comprar um poder novo no nível 3 custa os níveis 1, 2 e 3 juntos, não só o nível 3 - refletido em qualquer custo que o carrinho da visualização Editar mostrar, não aqui.
- **Listar cada nível / Usar contador é uma escolha para a ficha inteira**, lembrada neste dispositivo - trocar em qualquer poder troca todos os poderes, em toda ficha que você abrir aqui, e continua assim da próxima vez.
- **Um nome personalizado sempre precisa de revisão.** Digitar um nome que não está no catálogo só salva onde esta seção permite, e mesmo assim sempre vai a um Narrador para aprovação, não importa como a sua crônica configurou a aprovação automática. As escolhas de Ancião ou superior nunca são personalizadas - só entradas reais do catálogo.
- **Uma escolha de Ancião ou superior é aditiva**, não uma substituição - você mantém o nível numerado da sua família e pode ter várias escolhas distintas de Ancião ou superior nela ao mesmo tempo.
- **Um poder de Magia de Sangue se distingue pelo seu caminho e pela sua tradição.** Duas linhas podem ter o mesmo caminho em tradições diferentes (Caminho do Sangue em Taumaturgia (Camarilla) e em Taumaturgia (Anarch)), e Remover, uma mudança de nível ou uma tradição reescrita atinge a linha em que você a usou, não a outra. Uma tradição digitada com outra grafia ("Dur-An-Ki", "Sadhanna") é guardada na grafia que o catálogo usa. Uma linha que já tem uma tradição que o catálogo não lista (uma "Taumaturgia" ou "Feitiçaria Koldunic" de uma importação antiga) a mantém enquanto você muda o nível; só uma tradição que você escolhe agora precisa ser uma que o catálogo lista. Se uma mudança deixasse a ficha com o mesmo caminho na mesma tradição duas vezes, ela é recusada com "já está nesta ficha" - remova a outra entrada.
- **Um Narrador é avisado quando uma ficha tem um caminho duas vezes.** Um caminho mantido com duas grafias de uma tradição mostra um aviso no topo da ficha e do editor; o editor pode remover a linha extra.
- **Um paradigma é exigido para adicionar um poder novo de Magia de Sangue, mas nunca para mantê-lo.** Um poder adicionado antes de esta seção pedir um paradigma logo de início só mostra "Escolher paradigma" na sua linha - um empurrão, não uma trava. Um Narrador revisando a mudança é a conferência de verdade, de um jeito ou de outro.
- **Qualquer paradigma que esta seção oferece vale para qualquer poder nela.** Os professores listados no catálogo para um caminho só vêm primeiro por conveniência - escolher outro paradigma real da lista é permitido e corretamente revisado.
- **Um nível tem um poder de cada vez.** Escolher outro poder em um nível troca o que você tinha ali; você nunca tem dois no mesmo nível, e o nível custa o que sempre custou. Um personagem que já tem o nível mantém o poder que tem hoje até escolher outro.
- **A escolha acompanha o nível.** Se o nível cai abaixo daquele em que você escolheu, a escolha cai junto.
- **Onde a sua crônica pede que um Narrador aprove uma troca, mudar uma escolha também espera aprovação.** Veja [Regras de Aprovação](approval-rules.md).
- **Remover marca, não apaga** - nada sai da ficha até você enviar as alterações pela visualização Editar.
- **Toda exibição de nível combina exatamente com a ficha e com um PDF assinado.**

## Solução de problemas

- **Não vejo Adicionar poder… nem um contador.** Você está olhando um personagem que não pode editar - veja o [Editor de Personagem](character-editor.md).
- **Não vejo uma lista de Nível sob um poder.** Você não tem nenhum nível desse poder em que o livro ofereça uma escolha, ou o nível em que você o tem só oferece o seu próprio poder.
- **Não vejo Adicionar um poder de Ancião ou superior….** Você ainda não tem nenhum nível numa família que tenha escolhas além da escada numerada.
- **Um nome que digitei diz que não está no catálogo.** Confira a grafia. Se é mesmo novo, esta seção pode não aceitar entradas personalizadas - pergunte a um Narrador.
- **O contador não sobe mais.** Você está no topo da escada desta seção - uma escolha de Ancião ou superior, se a família tem alguma, é um controle separado abaixo da lista.
- **Um poder meu mostra um número maior do que a escada vai.** Alguns personagens migraram com um total único cobrindo a escada inteira *mais* poderes acima dela - "Celerity 9" querendo dizer nove poderes de Celerity, não um nono degrau. Esses mantêm o número e são deixados em paz. O contador **desce** uma posse assim **uma de cada vez** em vez de jogá-la de volta ao topo da escada, então nada é descartado em silêncio.
- **Trocar Listar cada nível / Usar contador mudou todos os outros poderes também.** Isso é esperado - é uma única configuração para a ficha inteira, não por poder.

## Relacionados

- [Editor de Personagem](character-editor.md)
- [Listas de Traços](trait-editor.md)
- [Sua Própria Ordem](player-order.md)
- [Reservas de Recurso e Campos de Identidade](pools-identity-editor.md)
- [Ficha de Personagem](character-sheet.md)
- [Como Funciona a Aprovação](approval-flow.md)
- [Guia do Jogador](../player-guide.md#2-editando-sua-ficha)
- [Guia do Narrador](../st-guide.md#3-criando-personagens)
