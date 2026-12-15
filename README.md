# Aviso de Login (plugin GLPI)

Plugin para GLPI 10 que mostra um popup de aviso logo depois do login, para os perfis escolhidos. Serve para comunicados aos usuários do Self-Service: manutenção programada, mudança de processo, termos que precisam ser aceitos etc.

![Aviso exibido após o login](docs/aviso.png)

Feito em PHP com a API de plugins do GLPI (CommonDBTM, Search, templates Twig), jQuery e o modal do Bootstrap que o próprio GLPI já carrega.

## O que ele faz

- Cadastro de avisos com título, mensagem com formatação (TinyMCE), perfis e período de exibição
- Dois modos:
  - **a cada login**: aparece uma vez por sessão e o usuário fecha com "Entendi"
  - **até confirmar a leitura**: o usuário marca "Li e estou ciente" e confirma; data e IP ficam registrados
- Aba "Confirmações de leitura" em cada aviso, mostrando quem leu e quando
- Botão para zerar as confirmações quando a mensagem muda
- Vários avisos ativos aparecem em sequência, do mais antigo para o mais novo
- Início e fim opcionais, para o aviso sair do ar sozinho
- Histórico de alterações (aba Histórico do GLPI)

## Detalhes de implementação

- Duas tabelas próprias, criadas na instalação e removidas na desinstalação
- O JS roda em todas as páginas, mas quem decide se existe aviso para o perfil ativo é o servidor (`ajax/check.php`)
- A confirmação (`ajax/ack.php`) só aceita avisos que realmente estão pendentes para aquele usuário, e usa o token CSRF do GLPI
- O HTML da mensagem passa pelo `RichText::getSafeHtml` antes de ir para o navegador
- Quando um usuário é excluído definitivamente, as confirmações dele são apagadas (hook `item_purge`)
- Perfis Self-Service e de interface simplificada só recebem o popup; não veem o cadastro

## Instalação

1. Copie a pasta para `glpi/plugins/avisologin`
2. Ajuste o dono dos arquivos: `chown -R www-data:www-data plugins/avisologin`
3. Em Configurar > Plugins, instale e ative "Aviso de Login"

## Uso

1. Configurar > Avisos de login > Adicionar
2. Preencha título e mensagem, escolha os perfis e o modo de exibição
3. Se nenhum perfil for escolhido, o aviso vale para o Self-Service e para os perfis de interface simplificada

## Requisitos

GLPI 10.0.x e PHP 7.4+

## Autor

Rodrigo Mayer · [LinkedIn](https://www.linkedin.com/in/rodrigo-mayer-silveira-42940612a)
