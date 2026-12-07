// Xuxa Viagens & Excursões — comportamento da página

// ---------- Utilidades ----------
const MESES = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];

function el(tag, classe, texto) {
  const e = document.createElement(tag);
  if (classe) e.className = classe;
  if (texto !== undefined) e.textContent = texto;   // textContent: nunca interpreta HTML
  return e;
}

function formatarData(iso, dias) {
  const [a, m, d] = iso.split('-').map(Number);
  const fim = new Date(a, m - 1, d + (dias - 1));
  if (dias <= 1) return d + ' de ' + MESES[m - 1];
  if (fim.getMonth() === m - 1) return d + ' e ' + fim.getDate() + ' de ' + MESES[m - 1];
  return d + ' de ' + MESES[m - 1] + ' a ' + fim.getDate() + ' de ' + MESES[fim.getMonth()];
}

function formatarPreco(v) {
  return v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL', minimumFractionDigits: 0 });
}

function formatarDataHora(texto) {
  const d = new Date(texto.replace(' ', 'T'));
  return isNaN(d) ? '' : d.toLocaleDateString('pt-BR');
}

function estrelas(nota) {
  const cheias = Math.round(nota);
  const box = el('span', 'estrelas-exibir');
  box.setAttribute('role', 'img');
  box.setAttribute('aria-label', 'Nota ' + nota + ' de 5');
  for (let i = 1; i <= 5; i++) {
    const s = el('span', i <= cheias ? '' : 'vazia', '★');
    box.appendChild(s);
  }
  return box;
}

async function chamarApi(url, opcoes) {
  const resp = await fetch(url, opcoes);
  let dados = {};
  try { dados = await resp.json(); } catch (e) { /* resposta sem JSON */ }
  if (!resp.ok || dados.ok === false) {
    throw new Error(dados.erro || 'Não foi possível concluir. Tente novamente.');
  }
  return dados;
}

function enviarJson(url, corpo) {
  return chamarApi(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(corpo)
  });
}

function mostrarRetorno(elemento, texto, tipo) {
  elemento.textContent = texto;
  elemento.className = 'retorno-form ' + tipo;
}

// ---------- Menu no celular ----------
const botaoMenu = document.getElementById('botao-menu');
const menu = document.getElementById('menu');

botaoMenu.addEventListener('click', function () {
  const aberto = menu.classList.toggle('mostrar');
  botaoMenu.setAttribute('aria-expanded', aberto);
});
menu.querySelectorAll('a').forEach(function (a) {
  a.addEventListener('click', function () {
    menu.classList.remove('mostrar');
    botaoMenu.setAttribute('aria-expanded', 'false');
  });
});

// ---------- Login do administrador ----------
const linkAdmin = document.getElementById('link-admin');
const dialogoAdmin = document.getElementById('dialogo-admin');

linkAdmin.addEventListener('click', function (ev) {
  if (typeof dialogoAdmin.showModal !== 'function') return;  // navegador antigo: segue o link normalmente
  ev.preventDefault();
  dialogoAdmin.showModal();
  document.getElementById('admin-senha').focus();
});
document.getElementById('fechar-admin').addEventListener('click', function () { dialogoAdmin.close(); });
dialogoAdmin.addEventListener('click', function (ev) {
  if (ev.target === dialogoAdmin) dialogoAdmin.close();   // clique fora fecha
});
dialogoAdmin.addEventListener('close', function () { document.getElementById('admin-senha').value = ''; });

// ---------- WhatsApp e e-mail (vêm do api/config.php) ----------
async function carregarContato() {
  try {
    const info = await chamarApi('api/info.php');
    const link = 'https://wa.me/' + info.whatsapp + '?text=' +
      encodeURIComponent('Olá! Vi o site e gostaria de saber mais sobre as excursões.');
    document.querySelectorAll('.link-whats').forEach(function (a) { a.href = link; });
    document.getElementById('whats-texto').textContent = info.whatsapp_texto;
    const mail = document.getElementById('email-link');
    mail.href = 'mailto:' + info.email;
    mail.textContent = info.email;
  } catch (e) { /* mantém os valores do HTML */ }
}

// ---------- Excursões ----------
let excursoes = [];

function montarCard(ex) {
  const card = el('div', 'card');

  const img = el('img', 'card-imagem');
  img.src = ex.imagem;
  img.alt = 'Imagem da excursão ' + ex.titulo;
  img.loading = 'lazy';
  img.width = 800; img.height = 500;
  img.addEventListener('error', function () { img.style.display = 'none'; });
  card.appendChild(img);

  const corpo = el('div', 'card-corpo');
  corpo.appendChild(el('h3', '', ex.titulo));
  corpo.appendChild(el('p', 'data-valor',
    formatarData(ex.data_inicio, ex.dias) + ' · ' + ex.dias + (ex.dias > 1 ? ' dias' : ' dia') +
    ' · a partir de ' + formatarPreco(ex.preco)));

  const nota = el('div', 'nota-media');
  if (ex.total_avaliacoes > 0) {
    nota.appendChild(estrelas(ex.media_nota));
    nota.appendChild(el('span', '',
      String(ex.media_nota).replace('.', ',') + ' (' + ex.total_avaliacoes +
      (ex.total_avaliacoes > 1 ? ' avaliações' : ' avaliação') + ')'));
  } else {
    nota.appendChild(el('span', '', 'Ainda sem avaliações'));
  }
  corpo.appendChild(nota);

  corpo.appendChild(el('p', '', ex.resumo));

  const acoes = el('div', 'card-acoes');
  const btnDet = el('button', 'botao-detalhes', 'Ver detalhes');
  btnDet.type = 'button';
  btnDet.setAttribute('aria-expanded', 'false');
  acoes.appendChild(btnDet);

  const btnRes = el('button', 'botao-detalhes botao-reservar', 'Quero reservar');
  btnRes.type = 'button';
  btnRes.addEventListener('click', function () {
    document.getElementById('c-excursao').value = String(ex.id);
    document.getElementById('reservar').scrollIntoView();
    document.getElementById('c-nome').focus({ preventScroll: true });
  });
  acoes.appendChild(btnRes);

  const btnAv = el('button', 'botao-detalhes', 'Avaliar');
  btnAv.type = 'button';
  btnAv.addEventListener('click', function () {
    document.getElementById('a-excursao').value = String(ex.id);
    document.getElementById('filtro-excursao').value = String(ex.id);
    carregarAvaliacoes();
    document.getElementById('depoimentos').scrollIntoView();
  });
  acoes.appendChild(btnAv);
  corpo.appendChild(acoes);

  const detalhes = el('div', 'detalhes');
  const p1 = el('p');
  p1.appendChild(el('strong', '', 'Duração: '));
  p1.appendChild(document.createTextNode(ex.duracao));
  detalhes.appendChild(p1);
  const p2 = el('p');
  p2.appendChild(el('strong', '', 'Inclui:'));
  detalhes.appendChild(p2);
  const ul = el('ul');
  ex.inclui.forEach(function (item) { ul.appendChild(el('li', '', item)); });
  detalhes.appendChild(ul);
  corpo.appendChild(detalhes);

  btnDet.addEventListener('click', function () {
    const aberto = detalhes.classList.toggle('mostrar');
    btnDet.textContent = aberto ? 'Esconder detalhes' : 'Ver detalhes';
    btnDet.setAttribute('aria-expanded', aberto);
  });

  card.appendChild(corpo);
  return card;
}

function preencherSelects() {
  ['c-excursao', 'a-excursao', 'filtro-excursao'].forEach(function (id) {
    const sel = document.getElementById(id);
    excursoes.forEach(function (ex) {
      const o = el('option', '', ex.titulo + ' — ' + formatarData(ex.data_inicio, ex.dias));
      o.value = String(ex.id);
      sel.appendChild(o);
    });
  });
}

async function carregarExcursoes() {
  const lista = document.getElementById('lista-excursoes');
  try {
    const dados = await chamarApi('api/excursoes.php');
    excursoes = dados.excursoes;
    lista.textContent = '';
    if (!excursoes.length) {
      lista.appendChild(el('p', '', 'Em breve novas excursões. Fale com a gente pelo WhatsApp!'));
      return;
    }
    excursoes.forEach(function (ex) { lista.appendChild(montarCard(ex)); });
    preencherSelects();
  } catch (e) {
    lista.textContent = '';
    lista.appendChild(el('p', 'aviso-erro',
      'Não foi possível carregar as excursões agora. Chame a gente no WhatsApp para saber as datas.'));
  }
}

// Atualiza só a nota média dos cards depois de uma nova avaliação
async function recarregarCards() {
  try {
    const dados = await chamarApi('api/excursoes.php');
    excursoes = dados.excursoes;
    const lista = document.getElementById('lista-excursoes');
    lista.textContent = '';
    excursoes.forEach(function (ex) { lista.appendChild(montarCard(ex)); });
  } catch (e) { /* mantém os cards atuais */ }
}

// ---------- Avaliações: listar ----------
async function carregarAvaliacoes() {
  const lista = document.getElementById('lista-avaliacoes');
  const id = document.getElementById('filtro-excursao').value;
  try {
    const dados = await chamarApi('api/avaliacoes.php' + (id !== '0' ? '?excursao_id=' + encodeURIComponent(id) : ''));
    lista.textContent = '';
    if (!dados.avaliacoes.length) {
      lista.appendChild(el('p', '', 'Ainda não há avaliações para esta excursão. Seja o primeiro a avaliar!'));
      return;
    }
    dados.avaliacoes.forEach(function (a) {
      const bq = el('blockquote');
      bq.appendChild(estrelas(a.nota));
      bq.appendChild(el('p', '', '“' + a.comentario + '”'));
      const ft = el('footer', '', '— ' + a.nome);
      ft.appendChild(document.createElement('br'));
      ft.appendChild(el('span', 'depoimento-excursao', a.excursao + ' · ' + formatarDataHora(a.criada_em)));
      bq.appendChild(ft);
      lista.appendChild(bq);
    });
  } catch (e) {
    lista.textContent = '';
    lista.appendChild(el('p', '', 'Não foi possível carregar as avaliações agora.'));
  }
}
document.getElementById('filtro-excursao').addEventListener('change', carregarAvaliacoes);

// ---------- Avaliações: enviar ----------
document.getElementById('form-avaliacao').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const form = ev.target;
  const retorno = document.getElementById('retorno-avaliacao');
  const botao = document.getElementById('btn-avaliacao');
  const nota = form.querySelector('input[name="nota"]:checked');

  if (form.excursao_id.value === '0') return mostrarRetorno(retorno, 'Escolha a excursão que você fez.', 'erro');
  if (form.nome.value.trim().length < 2) return mostrarRetorno(retorno, 'Informe seu nome.', 'erro');
  if (!nota) return mostrarRetorno(retorno, 'Escolha uma nota de 1 a 5 estrelas.', 'erro');
  if (form.comentario.value.trim().length < 5) return mostrarRetorno(retorno, 'Escreva um comentário com pelo menos 5 letras.', 'erro');

  botao.disabled = true;
  try {
    const resp = await enviarJson('api/avaliacoes.php', {
      excursao_id: Number(form.excursao_id.value),
      nome: form.nome.value,
      nota: Number(nota.value),
      comentario: form.comentario.value,
      site: form.site.value
    });
    mostrarRetorno(retorno, resp.mensagem || 'Obrigado pela avaliação!', 'ok');
    const escolhida = form.excursao_id.value;
    form.reset();
    document.getElementById('filtro-excursao').value = escolhida;
    carregarAvaliacoes();
    recarregarCards();
  } catch (e) {
    mostrarRetorno(retorno, e.message, 'erro');
  } finally {
    botao.disabled = false;
  }
});

// ---------- Formulário de contato / reserva ----------
const campoTelefone = document.getElementById('c-telefone');
campoTelefone.addEventListener('input', function () {
  // máscara simples: (00) 00000-0000
  let n = campoTelefone.value.replace(/\D/g, '').slice(0, 11);
  if (n.length > 6) n = '(' + n.slice(0, 2) + ') ' + n.slice(2, n.length === 11 ? 7 : 6) + '-' + n.slice(n.length === 11 ? 7 : 6);
  else if (n.length > 2) n = '(' + n.slice(0, 2) + ') ' + n.slice(2);
  campoTelefone.value = n;
});

document.getElementById('form-contato').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  const form = ev.target;
  const retorno = document.getElementById('retorno-contato');
  const botao = document.getElementById('btn-contato');
  const telefone = form.telefone.value.replace(/\D/g, '');

  if (form.nome.value.trim().length < 2) return mostrarRetorno(retorno, 'Informe seu nome.', 'erro');
  if (telefone.length < 10) return mostrarRetorno(retorno, 'Informe o telefone com DDD.', 'erro');
  if (form.email.value && !form.email.checkValidity()) return mostrarRetorno(retorno, 'O e-mail informado não parece válido.', 'erro');
  if (!(Number(form.pessoas.value) >= 1)) return mostrarRetorno(retorno, 'Informe quantas pessoas vão.', 'erro');

  // No celular, abrir a janela antes do await evita bloqueio de pop-up
  const janela = window.open('', '_blank');

  botao.disabled = true;
  try {
    const resp = await enviarJson('api/contato.php', {
      nome: form.nome.value,
      telefone: telefone,
      email: form.email.value,
      excursao_id: Number(form.excursao_id.value),
      pessoas: Number(form.pessoas.value),
      mensagem: form.mensagem.value,
      canal: 'whatsapp',
      site: form.site.value
    });
    mostrarRetorno(retorno, resp.mensagem, 'ok');
    if (resp.whatsapp_url) {
      if (janela) janela.location.href = resp.whatsapp_url;
      else window.location.href = resp.whatsapp_url;
    }
    form.reset();
  } catch (e) {
    if (janela) janela.close();
    mostrarRetorno(retorno, e.message, 'erro');
  } finally {
    botao.disabled = false;
  }
});

// ---------- Início ----------
carregarContato();
carregarExcursoes();
carregarAvaliacoes();
