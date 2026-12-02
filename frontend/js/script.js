// ArenaSports - JavaScript

// Quando o frontend é aberto diretamente (file://), usa a API local na porta 8000.
// Quando é servido por outro servidor local (ex.: 5500), também aponta para a API na 8000.
// Em produção (mesmo domínio) ou quando servido pelo próprio backend PHP, usa rotas relativas.
const API_BASE = (() => {
    if (typeof window !== 'undefined' && window.ARENASPORTS_API_BASE) {
        return String(window.ARENASPORTS_API_BASE).replace(/\/+$/, '');
    }

    if (location.protocol === 'file:') return 'http://127.0.0.1:8000';

    const local = ['localhost', '127.0.0.1', '::1'].includes(location.hostname);

    if (!local || location.port === '8000') return '';

    return `${location.protocol}//${location.hostname}:8000`;
})();

const $ = id => document.getElementById(id);

const STATUS = {
    aberto: 'Aberto',
    em_andamento: 'Em andamento',
    finalizado: 'Finalizado',
    cancelado: 'Cancelado',
    agendada: 'Agendada',
    finalizada: 'Finalizada',
    cancelada: 'Cancelada'
};

const estado = {
    torneios: [],
    equipes: [],
    partidas: [],
    confirmacao: null
};

// FUNÇÕES GERAIS

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[c]);
}

function dataBR(data) {
    if (!data) return '-';

    const [ano, mes, dia] = String(data).slice(0, 10).split('-');
    return `${dia}/${mes}/${ano}`;
}

function dataHoraBR(data) {
    if (!data) return '-';

    const [dia, hora = ''] = String(data).replace(' ', 'T').split('T');
    return `${dataBR(dia)} ${hora.slice(0, 5)}`;
}

function badge(status) {
    return `<span class="badge badge-${escapar(status)}">${escapar(STATUS[status] || status || '-')}</span>`;
}

function toast(mensagem, tipo = 'sucesso') {
    const container = $('toast-container');
    if (!container) return;

    const aviso = document.createElement('div');
    aviso.className = `toast ${tipo}`;
    aviso.textContent = mensagem;

    container.appendChild(aviso);
    setTimeout(() => aviso.remove(), 3500);
}

function erroForm(id, mensagem = '') {
    const campo = $(id);
    if (!campo) return;

    campo.textContent = mensagem;
    campo.hidden = !mensagem;
}

async function api(caminho, metodo = 'GET', dados = null) {
    const resposta = await fetch(API_BASE + caminho, {
        method: metodo,
        headers: {
            'Content-Type': 'application/json'
        },
        ...(dados ? { body: JSON.stringify(dados) } : {})
    });

    const texto = await resposta.text();
    let resultado = null;

    try {
        resultado = texto ? JSON.parse(texto) : null;
    } catch {
        resultado = null;
    }

    if (!resposta.ok) {
        throw new Error(resultado?.erro || resultado?.mensagem || `Erro HTTP ${resposta.status}`);
    }

    return resultado;
}

function idTorneioUrl() {
    const id = new URLSearchParams(location.search).get('torneio_id');
    return id && /^\d+$/.test(id) ? id : '';
}

function preencherTorneios(campo, todos = false, selecionado = '') {
    const select = $(campo);
    if (!select) return;

    const valor = selecionado || select.value;

    select.innerHTML =
        `<option value="">${todos ? 'Todos os torneios' : 'Selecione um torneio'}</option>` +
        estado.torneios.map(t => `
            <option value="${t.id}">
                ${escapar(t.nome)} (${escapar(t.esporte)})
            </option>
        `).join('');

    if (valor) select.value = String(valor);
}

// MODAIS

function abrirModal(id) {
    const modal = $(id);
    if (!modal) return;

    modal.classList.add('aberto');
    modal.setAttribute('aria-hidden', 'false');
}

function fecharModal(id) {
    const modal = $(id);
    if (!modal) return;

    modal.classList.remove('aberto');
    modal.setAttribute('aria-hidden', 'true');
}

function confirmar(mensagem, acao) {
    if ($('texto-confirmar')) {
        $('texto-confirmar').textContent = mensagem;
    }

    estado.confirmacao = acao;
    abrirModal('modal-confirmar');
}

function configurarModais() {
    document.querySelectorAll('[data-fechar]').forEach(botao => {
        botao.addEventListener('click', () => {
            fecharModal(botao.dataset.fechar);
        });
    });

    document.querySelectorAll('.modal-fundo').forEach(modal => {
        modal.addEventListener('click', e => {
            if (e.target === modal) fecharModal(modal.id);
        });
    });

    $('btn-confirmar-exclusao')?.addEventListener('click', async () => {
        if (!estado.confirmacao) return;

        try {
            await estado.confirmacao();
        } catch (e) {
            toast(e.message, 'erro');
        }

        estado.confirmacao = null;
        fecharModal('modal-confirmar');
    });
}

// CONEXÃO COM A API

async function verificarApi() {
    const elemento = $('status-api');
    const texto = $('status-api-texto');

    if (!elemento) return;

    try {
        await api('/health');

        elemento.classList.remove('offline');
        elemento.classList.add('online');

        if (texto) texto.textContent = 'API conectada';
    } catch {
        elemento.classList.remove('online');
        elemento.classList.add('offline');

        if (texto) texto.textContent = 'API desconectada';
    }
}

// INÍCIO

async function iniciarInicio() {
    const [torneios, equipes, partidas] = await Promise.all([
        api('/torneios'),
        api('/equipes'),
        api('/partidas')
    ]);

    Object.assign(estado, { torneios, equipes, partidas });

    if ($('kpi-torneios')) $('kpi-torneios').textContent = torneios.length;
    if ($('kpi-equipes')) $('kpi-equipes').textContent = equipes.length;
    if ($('kpi-partidas')) $('kpi-partidas').textContent = partidas.length;

    if ($('kpi-finalizadas')) {
        $('kpi-finalizadas').textContent =
            partidas.filter(p => p.status === 'finalizada').length;
    }

    if ($('home-torneios')) {
        $('home-torneios').innerHTML = torneios.slice(0, 5).map(t => `
            <tr>
                <td>${escapar(t.nome)}</td>
                <td>${escapar(t.esporte)}</td>
                <td>${badge(t.status)}</td>
                <td>
                    <a href="classificacao.html?torneio_id=${Number(t.id)}">Classificação</a>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="4">Nenhum torneio cadastrado.</td></tr>';
    }

    if ($('home-partidas')) {
        $('home-partidas').innerHTML = partidas.slice(0, 5).map(p => `
            <tr>
                <td>
                    ${escapar(p.equipe_casa_nome)} x ${escapar(p.equipe_visitante_nome)}
                    <br>
                    <small>${Number(p.placar_casa)} x ${Number(p.placar_visitante)}</small>
                </td>
                <td>${dataHoraBR(p.data_partida)}</td>
                <td>${badge(p.status)}</td>
            </tr>
        `).join('') || '<tr><td colspan="3">Nenhuma partida cadastrada.</td></tr>';
    }
}

// TORNEIOS

function renderizarTorneios() {
    const busca = $('filtro-torneio-busca')?.value.toLowerCase() || '';
    const status = $('filtro-torneio-status')?.value || '';

    const lista = estado.torneios.filter(t =>
        (!status || t.status === status) &&
        [t.nome, t.esporte, t.local_torneio].some(v =>
            String(v || '').toLowerCase().includes(busca)
        )
    );

    $('lista-torneios').innerHTML = lista.map(t => `
        <tr>
            <td>${escapar(t.nome)}</td>
            <td>${escapar(t.esporte)}</td>
            <td>${dataBR(t.data_inicio)} até ${dataBR(t.data_fim)}</td>
            <td>${escapar(t.local_torneio)}</td>
            <td>${escapar(t.descricao || '-')}</td>
            <td>${badge(t.status)}</td>
            <td>
                <button type="button" onclick="abrirEdicaoTorneio(${Number(t.id)})">Editar</button>
                <button type="button" onclick="excluirTorneio(${Number(t.id)})">Excluir</button>
                <a href="classificacao.html?torneio_id=${Number(t.id)}">Tabela</a>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="7">Nenhum torneio encontrado.</td></tr>';
}

async function carregarTorneios() {
    const resultado = await api('/torneios');

    if (!Array.isArray(resultado)) {
        throw new Error('A API não retornou uma lista de torneios. Verifique a rota GET /torneios.');
    }

    estado.torneios = resultado;
    renderizarTorneios();
}
function novoTorneio() {
    $('form-torneio').reset();
    $('torneio-id').value = '';
    $('torneio-status').value = 'aberto';
    $('titulo-modal-torneio').textContent = 'Novo Torneio';

    erroForm('erro-torneio');
    abrirModal('modal-torneio');
}

window.abrirEdicaoTorneio = id => {
    const t = estado.torneios.find(t => Number(t.id) === Number(id));
    if (!t) return;

    Object.entries({
        'torneio-id': t.id,
        'torneio-nome': t.nome,
        'torneio-esporte': t.esporte,
        'torneio-data-inicio': t.data_inicio,
        'torneio-data-fim': t.data_fim,
        'torneio-local': t.local_torneio,
        'torneio-status': t.status,
        'torneio-descricao': t.descricao || ''
    }).forEach(([id, valor]) => {
        $(id).value = valor ?? '';
    });

    $('titulo-modal-torneio').textContent = 'Editar Torneio';
    erroForm('erro-torneio');
    abrirModal('modal-torneio');
};

window.excluirTorneio = id => {
    const t = estado.torneios.find(t => Number(t.id) === Number(id));

    confirmar(
        `Excluir o torneio ${t?.nome || ''}? Equipes e partidas também serão excluídas.`,
        async () => {
            await api(`/torneios/${id}`, 'DELETE');
            toast('Torneio excluído.');
            await carregarTorneios();
        }
    );
};

async function salvarTorneio(e) {
    e.preventDefault();

    const id = $('torneio-id').value;

    const dados = {
        nome: $('torneio-nome').value.trim(),
        esporte: $('torneio-esporte').value.trim(),
        data_inicio: $('torneio-data-inicio').value,
        data_fim: $('torneio-data-fim').value,
        local_torneio: $('torneio-local').value.trim(),
        status: $('torneio-status').value,
        descricao: $('torneio-descricao').value.trim()
    };

    try {
        await api(id ? `/torneios/${id}` : '/torneios', id ? 'PUT' : 'POST', dados);

        toast('Torneio salvo com sucesso.');
        fecharModal('modal-torneio');
        await carregarTorneios();
    } catch (e) {
        erroForm('erro-torneio', e.message);
    }
}

async function iniciarTorneios() {
    $('btn-novo-torneio').addEventListener('click', novoTorneio);
    $('form-torneio').addEventListener('submit', salvarTorneio);
    $('filtro-torneio-busca').addEventListener('input', renderizarTorneios);
    $('filtro-torneio-status').addEventListener('change', renderizarTorneios);

    await carregarTorneios();
}

// EQUIPES

function renderizarEquipes() {
    const busca = $('filtro-equipe-busca')?.value.toLowerCase() || '';
    const torneio = $('filtro-equipe-torneio')?.value || '';

    const lista = estado.equipes.filter(e =>
        (!torneio || String(e.torneio_id) === torneio) &&
        [e.nome, e.responsavel, e.torneio_nome].some(v =>
            String(v || '').toLowerCase().includes(busca)
        )
    );

    $('lista-equipes').innerHTML = lista.map(e => `
        <tr>
            <td>${escapar(e.nome)}</td>
            <td>${escapar(e.torneio_nome || '-')}</td>
            <td>${escapar(e.responsavel)}</td>
            <td>${escapar(e.telefone || '-')}</td>
            <td>${escapar(e.email || '-')}</td>
            <td>
                <button type="button" onclick="abrirEdicaoEquipe(${Number(e.id)})">Editar</button>
                <button type="button" onclick="excluirEquipe(${Number(e.id)})">Excluir</button>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="6">Nenhuma equipe encontrada.</td></tr>';
}

async function carregarEquipes() {
    estado.equipes = await api('/equipes');
    renderizarEquipes();
}

function novaEquipe() {
    $('form-equipe').reset();
    $('equipe-id').value = '';

    preencherTorneios('equipe-torneio-id');
    $('titulo-modal-equipe').textContent = 'Nova Equipe';

    erroForm('erro-equipe');
    abrirModal('modal-equipe');
}

window.abrirEdicaoEquipe = id => {
    const e = estado.equipes.find(e => Number(e.id) === Number(id));
    if (!e) return;

    $('equipe-id').value = e.id;
    $('equipe-nome').value = e.nome;

    preencherTorneios('equipe-torneio-id', false, e.torneio_id);

    $('equipe-responsavel').value = e.responsavel;
    $('equipe-telefone').value = e.telefone || '';
    $('equipe-email').value = e.email || '';

    $('titulo-modal-equipe').textContent = 'Editar Equipe';

    erroForm('erro-equipe');
    abrirModal('modal-equipe');
};

window.excluirEquipe = id => confirmar('Deseja excluir esta equipe?', async () => {
    await api(`/equipes/${id}`, 'DELETE');
    toast('Equipe excluída.');
    await carregarEquipes();
});

async function salvarEquipe(e) {
    e.preventDefault();

    const id = $('equipe-id').value;

    const dados = {
        nome: $('equipe-nome').value.trim(),
        torneio_id: Number($('equipe-torneio-id').value),
        responsavel: $('equipe-responsavel').value.trim(),
        telefone: $('equipe-telefone').value.trim(),
        email: $('equipe-email').value.trim()
    };

    try {
        await api(id ? `/equipes/${id}` : '/equipes', id ? 'PUT' : 'POST', dados);

        toast('Equipe salva com sucesso.');
        fecharModal('modal-equipe');
        await carregarEquipes();
    } catch (e) {
        erroForm('erro-equipe', e.message);
    }
}

async function iniciarEquipes() {
    $('btn-nova-equipe').addEventListener('click', novaEquipe);
    $('form-equipe').addEventListener('submit', salvarEquipe);
    $('filtro-equipe-busca').addEventListener('input', renderizarEquipes);
    $('filtro-equipe-torneio').addEventListener('change', renderizarEquipes);

    estado.torneios = await api('/torneios');

    preencherTorneios('filtro-equipe-torneio', true, idTorneioUrl());
    preencherTorneios('equipe-torneio-id');

    await carregarEquipes();
}

// PARTIDAS

function preencherEquipes(torneioId, casa = '', visitante = '') {
    const equipes = estado.equipes.filter(e =>
        String(e.torneio_id) === String(torneioId)
    );

    ['partida-equipe-casa', 'partida-equipe-visitante'].forEach((id, i) => {
        const select = $(id);
        if (!select) return;

        select.innerHTML =
            '<option value="">Selecione a equipe</option>' +
            equipes.map(e => `
                <option value="${e.id}">${escapar(e.nome)}</option>
            `).join('');

        select.value = String(i === 0 ? casa : visitante);
    });
}

function renderizarPartidas() {
    const busca = $('filtro-partida-busca')?.value.toLowerCase() || '';
    const torneio = $('filtro-partida-torneio')?.value || '';
    const status = $('filtro-partida-status')?.value || '';

    const lista = estado.partidas.filter(p =>
        (!torneio || String(p.torneio_id) === torneio) &&
        (!status || p.status === status) &&
        [p.torneio_nome, p.equipe_casa_nome, p.equipe_visitante_nome].some(v =>
            String(v || '').toLowerCase().includes(busca)
        )
    );

    $('lista-partidas').innerHTML = lista.map(p => `
        <tr>
            <td>${dataHoraBR(p.data_partida)}</td>
            <td>${escapar(p.torneio_nome || '-')}</td>
            <td>
                ${escapar(p.equipe_casa_nome)} x ${escapar(p.equipe_visitante_nome)}
                <br>
                <strong>${Number(p.placar_casa)} x ${Number(p.placar_visitante)}</strong>
            </td>
            <td>${badge(p.status)}</td>
            <td>
                <button type="button" onclick="abrirEdicaoPartida(${Number(p.id)})">Editar</button>
                <button type="button" onclick="abrirPlacar(${Number(p.id)})">Placar</button>
                <button type="button" onclick="excluirPartida(${Number(p.id)})">Excluir</button>
            </td>
        </tr>
    `).join('') || '<tr><td colspan="5">Nenhuma partida encontrada.</td></tr>';
}

async function carregarPartidas() {
    estado.partidas = await api('/partidas');
    renderizarPartidas();
}

function novaPartida() {
    $('form-partida').reset();
    $('partida-id').value = '';

    preencherTorneios('partida-torneio-id', false, idTorneioUrl());
    preencherEquipes($('partida-torneio-id').value);

    $('partida-placar-casa').value = 0;
    $('partida-placar-visitante').value = 0;
    $('partida-status').value = 'agendada';

    $('titulo-modal-partida').textContent = 'Nova Partida';

    erroForm('erro-partida');
    abrirModal('modal-partida');
}

window.abrirEdicaoPartida = id => {
    const p = estado.partidas.find(p => Number(p.id) === Number(id));
    if (!p) return;

    $('partida-id').value = p.id;

    preencherTorneios('partida-torneio-id', false, p.torneio_id);
    preencherEquipes(p.torneio_id, p.equipe_casa_id, p.equipe_visitante_id);

    $('partida-data').value = String(p.data_partida).replace(' ', 'T').slice(0, 16);
    $('partida-placar-casa').value = p.placar_casa;
    $('partida-placar-visitante').value = p.placar_visitante;
    $('partida-status').value = p.status;

    $('titulo-modal-partida').textContent = 'Editar Partida';

    erroForm('erro-partida');
    abrirModal('modal-partida');
};

window.excluirPartida = id => confirmar('Deseja excluir esta partida?', async () => {
    await api(`/partidas/${id}`, 'DELETE');
    toast('Partida excluída.');
    await carregarPartidas();
});

async function salvarPartida(e) {
    e.preventDefault();

    const id = $('partida-id').value;

    const dados = {
        torneio_id: Number($('partida-torneio-id').value),
        equipe_casa_id: Number($('partida-equipe-casa').value),
        equipe_visitante_id: Number($('partida-equipe-visitante').value),
        data_partida: $('partida-data').value,
        placar_casa: Number($('partida-placar-casa').value || 0),
        placar_visitante: Number($('partida-placar-visitante').value || 0),
        status: $('partida-status').value
    };

    try {
        await api(id ? `/partidas/${id}` : '/partidas', id ? 'PUT' : 'POST', dados);

        toast('Partida salva com sucesso.');
        fecharModal('modal-partida');
        await carregarPartidas();
    } catch (e) {
        erroForm('erro-partida', e.message);
    }
}

window.abrirPlacar = id => {
    const p = estado.partidas.find(p => Number(p.id) === Number(id));
    if (!p) return;

    $('placar-partida-id').value = p.id;
    $('placar-casa').value = p.placar_casa;
    $('placar-visitante').value = p.placar_visitante;
    $('placar-status').value = p.status;

    $('placar-nome-casa').textContent = p.equipe_casa_nome || 'Casa';
    $('placar-nome-visitante').textContent = p.equipe_visitante_nome || 'Visitante';

    $('placar-confronto-label').textContent =
        `${p.equipe_casa_nome} x ${p.equipe_visitante_nome}`;

    erroForm('erro-placar');
    abrirModal('modal-placar');
};

async function salvarPlacar(e) {
    e.preventDefault();

    try {
        const id = $('placar-partida-id').value;

        await api(`/partidas/${id}/placar`, 'PATCH', {
            placar_casa: Number($('placar-casa').value),
            placar_visitante: Number($('placar-visitante').value),
            status: $('placar-status').value
        });

        toast('Placar atualizado.');
        fecharModal('modal-placar');
        await carregarPartidas();
    } catch (e) {
        erroForm('erro-placar', e.message);
    }
}

async function iniciarPartidas() {
    $('btn-nova-partida').addEventListener('click', novaPartida);
    $('form-partida').addEventListener('submit', salvarPartida);
    $('form-placar').addEventListener('submit', salvarPlacar);

    $('filtro-partida-torneio').addEventListener('change', renderizarPartidas);
    $('filtro-partida-status').addEventListener('change', renderizarPartidas);

    $('filtro-partida-busca')?.addEventListener('input', renderizarPartidas);

    $('partida-torneio-id').addEventListener('change', () => {
        preencherEquipes($('partida-torneio-id').value);
    });

    estado.torneios = await api('/torneios');
    estado.equipes = await api('/equipes');

    preencherTorneios('filtro-partida-torneio', true, idTorneioUrl());
    preencherTorneios('partida-torneio-id');

    await carregarPartidas();
}

// CLASSIFICAÇÃO

async function iniciarClassificacao() {
    const select = $('filtro-classificacao-torneio') || $('classificacao-torneio');
    const tabela = $('lista-classificacao') || $('tabela-classificacao');
    const podio = $('podio-classificacao');

    if (!select || !tabela) return;

    estado.torneios = await api('/torneios');

    preencherTorneios(select.id, false, idTorneioUrl());

    async function carregar() {
        const id = select.value;

        if (!id) {
            tabela.innerHTML = '<tr><td colspan="11">Selecione um torneio.</td></tr>';
            if (podio) podio.innerHTML = '';
            return;
        }

        try {
            const resultado = await api(`/torneios/${id}/classificacao`);
            const lista = resultado.classificacao || [];

            tabela.innerHTML = lista.map((e, i) => `
                <tr>
                    <td>${i + 1}º</td>
                    <td>${escapar(e.equipe_nome || e.nome)}</td>
                    <td>${escapar(e.responsavel || '-')}</td>
                    <td>${Number(e.jogos || 0)}</td>
                    <td>${Number(e.vitorias || 0)}</td>
                    <td>${Number(e.empates || 0)}</td>
                    <td>${Number(e.derrotas || 0)}</td>
                    <td>${Number(e.gols_pro || 0)}</td>
                    <td>${Number(e.gols_contra || 0)}</td>
                    <td>${Number(e.saldo_gols || 0)}</td>
                    <td><strong>${Number(e.pontos || 0)}</strong></td>
                </tr>
            `).join('') || '<tr><td colspan="11">Ainda não há equipes na classificação.</td></tr>';

            if (podio) {
                podio.innerHTML = lista.slice(0, 3).map((e, i) => `
                    <div class="podio-card pos-${i + 1}">
                        <strong>${i + 1}º lugar</strong>
                        <span>${escapar(e.equipe_nome || e.nome)}</span>
                        <b>${Number(e.pontos || 0)} pontos</b>
                    </div>
                `).join('');

                podio.hidden = lista.length === 0;
            }
        } catch (e) {
            toast(e.message, 'erro');
        }
    }

    select.addEventListener('change', carregar);
    await carregar();
}

// INICIALIZAÇÃO

document.addEventListener('DOMContentLoaded', async () => {
    configurarModais();
    verificarApi();

    const pagina = document.body.dataset.pagina;

    const paginas = {
        inicio: iniciarInicio,
        torneios: iniciarTorneios,
        equipes: iniciarEquipes,
        partidas: iniciarPartidas,
        classificacao: iniciarClassificacao
    };

    try {
        if (paginas[pagina]) {
            await paginas[pagina]();
        }
    } catch (e) {
        console.error(e);
        toast(e.message, 'erro');
    }
});
