# Padrões para revisão das interfaces

Este documento reúne os padrões definidos nas revisões de **Controle de Acesso** e **Registros de Acesso**. Use essas páginas como referência ao revisar as demais, adaptando os componentes e as regras ao contexto de cada tela.

## Conteúdo e identidade

- Textos, mensagens de erro, tooltips e rótulos visíveis devem estar em português; nomes de código devem estar em inglês.
- Use ícones SVG, como os de `lucide-vue-next`, em vez de emojis. Ícones que executam ações precisam de um nome acessível.
- Mantenha títulos, subtítulos, espaçamentos e botões coerentes com as páginas existentes. Evite repetir uma mesma ação em lugares redundantes.
- Reutilize os componentes existentes, como `AuthInput`, `AuthPrimaryButton`, `AppTooltip`, `AppInlineNotice` e `SensitiveValue`, quando forem apropriados.

## Layout, temas e responsividade

- Confira as telas em desktop e mobile, sem corte de conteúdo ou rolagem horizontal indesejada. Use tabela ou cartões conforme o espaço disponível.
- Cards dentro de uma seção devem manter fundo coerente com a seção e bordas discretas: cinza claro no tema claro e menos contrastante no tema escuro. Indique o hover sem prejudicar a leitura.
- Use os tokens e variantes de tema já existentes. Verifique a aparência real em ambos os modos: algumas regras globais em `resources/css/app.css` têm precedência sobre utilitários do Tailwind.
- Botões primários e secundários devem indicar hover e clique, e mostrar cursor de mão quando disponíveis. Estados desabilitados devem ser identificáveis.
- Em Controle de Acesso, use os mesmos ícones nas ações da tabela e dos cartões, com botões de 44 × 44 px, nomes acessíveis e tooltips. Nos cartões, alinhe as ações à direita dos dados; em telas estreitas, distribua-as em duas colunas.
- Mantenha estáveis as larguras das colunas ao ativar ou desativar a privacidade. Textos longos devem mostrar reticências e revelar o conteúdo completo no tooltip, sem causar sobreposição.
- Chips de perfil devem ocupar apenas o espaço necessário ao texto, respeitando a largura disponível.
- Agrupe ações relacionadas; em Registros de Acesso, Atualizar e Exportar permanecem lado a lado, com o tooltip antes no desktop e depois no mobile.
- Nos menus desktop e mobile, diferencie a página selecionada da opção em carregamento. Mantenha a saída no cabeçalho, sem duplicá-la no menu desktop.

## Carregamento, filtros e erros

- Carregue dados independentes de forma assíncrona e apresente cada seção assim que sua própria resposta estiver disponível.
- No carregamento inicial, use skeletons com formato próximo ao conteúdo final para tabelas, cartões e gráficos. Não mostre contagem zero ou estado vazio antes de receber a resposta.
- Skeletons devem funcionar nos dois temas e nos diferentes tamanhos de tela, ter indicação acessível de carregamento e respeitar `prefers-reduced-motion`.
- Em filtros, paginação e atualização, mantenha os dados já exibidos durante a nova requisição e apresente um indicador de carregamento, evitando piscar ou recriar a tabela inteira.
- Mostre erros em português e ofereça nova tentativa quando aplicável. Falha de carregamento não deve ser apresentada como lista vazia ou sucesso.
- Filtros de listas paginadas devem ser aplicados no servidor antes da paginação. A exportação deve usar os mesmos filtros exibidos.
- Em Registros de Acesso, os seletores de mês e ano usam `AppSelect`, permitem retornar a todos os períodos e filtram o histórico e sua exportação; os gráficos mantêm seus próprios períodos.
- Evite atualizar uma página já desmontada ou exibir erros de requisições canceladas durante a navegação.

## Navegação e movimento

- Nas duas páginas administrativas, a navegação pelo menu usa Inertia para evitar recarregar a página. O conteúdo desliza entre as telas, com direção invertida no retorno.
- A transição deve ficar limitada à área de conteúdo, sem sobrepor o menu, inclusive quando a página de origem estiver rolada. Respeite movimento reduzido e mantenha a navegação funcional em navegadores sem suporte a View Transitions.
- Ao aplicar esse padrão a outras páginas, verifique autenticação, histórico, tratamento de falhas e preservação do comportamento dos links antes de substituir a navegação existente.

## Formulários, teclado e notificações

- Formulários recolhíveis devem abrir e fechar suavemente, sem deixar campos ocultos acessíveis ao teclado. Ao cancelar, descarte os dados e devolva o foco ao controle de abertura.
- Na edição inline, posicione o cursor ao final do nome existente; **Enter** salva e **Esc** cancela. Não envie alterações quando nenhum valor foi modificado.
- Evite envios duplicados enquanto uma ação está em andamento. Exiba o resultado de forma clara e mantenha mensagens e validações em português.
- Ações por ícone devem ter dicas acessíveis por teclado; ações indisponíveis devem explicar o motivo. Durante operações, indique o carregamento e respeite movimento reduzido.
- Na criação de acesso, o envio de boas-vindas é opcional e contém um link de uso único para definir a senha, nunca a senha inicial. Se o envio falhar, informe que o acesso já foi criado.
- Utilize o tratamento de CSRF existente em `resources/js/utils/csrf.ts` para ações que dele necessitem. Não desative a proteção.
- Notificações devem permanecer legíveis nos dois temas e não ficar escondidas sob o cabeçalho fixo. Avisos de sucesso devem manter o destaque verde.

## Privacidade e segurança

- Respeite o modo de privacidade existente para dados sensíveis exibidos na tela. A edição pode mostrar o campo que está sendo editado; exportações mantêm seus dados reais.
- Tooltips devem explicar regras relevantes de forma objetiva, sem expor dados sensíveis quando o modo de privacidade estiver ativo.
- Para valores ocultos, o tooltip deve mostrar “Modo oculto ativado”, nunca o valor original.
- Não substitua validações e autorizações do backend por controles visuais. Preserve o isolamento por empresa e os contratos existentes das APIs.

## Validação das próximas revisões

- Teste carregamento inicial, atualização, filtros, erro e nova tentativa, estados vazios e navegação por teclado.
- Confira desktop, mobile, temas claro e escuro, movimento reduzido e ausência de sobreposição do menu.
- Verifique alinhamento e tamanho dos botões, truncamento e tooltips, além da estabilidade das colunas ao alternar a privacidade.
- Para testes no navegador, prefira respostas simuladas para operações de escrita e não altere dados reais desnecessariamente.
- Em desenvolvimento, use Docker/Sail e o Vite com hot reload; não é necessário executar build para mudanças rotineiras de interface.
