const API_BASE = 'https://bibliaapi.com.br/api/v2/app';
const SITE_BASE = 'https://bibliaapi.com.br';
const VERSION = 'ACF';

const BOOK_ALIASES = {
  gn: 'gn', genesis: 'gn', gênesis: 'gn',
  ex: 'ex', exodo: 'ex', êxodo: 'ex',
  lv: 'lv', levitico: 'lv', levítico: 'lv',
  nm: 'nm', numeros: 'nm', números: 'nm',
  dt: 'dt', deuteronomio: 'dt', deuteronômio: 'dt',
  js: 'js', josue: 'js', josué: 'js',
  jz: 'jz', juizes: 'jz', juízes: 'jz',
  rt: 'rt', rute: 'rt',
  '1sm': '1sm', '1samuel': '1sm',
  '2sm': '2sm', '2samuel': '2sm',
  '1rs': '1rs', '1reis': '1rs',
  '2rs': '2rs', '2reis': '2rs',
  '1cr': '1cr', '1cronicas': '1cr', '1crônicas': '1cr',
  '2cr': '2cr', '2cronicas': '2cr', '2crônicas': '2cr',
  ed: 'ed', esdras: 'ed',
  ne: 'ne', neemias: 'ne',
  et: 'et', ester: 'et',
  jo: 'jo', joao: 'jo', joão: 'jo', john: 'jo',
  job: 'job', jó: 'job',
  sl: 'sl', salmos: 'sl', salmo: 'sl',
  pv: 'pv', proverbios: 'pv', provérbios: 'pv',
  ec: 'ec', eclesiastes: 'ec',
  ct: 'ct', cantares: 'ct',
  is: 'is', isaias: 'is', isaías: 'is',
  jr: 'jr', jeremias: 'jr',
  lm: 'lm', lamentacoes: 'lm', lamentações: 'lm',
  ez: 'ez', ezequiel: 'ez',
  dn: 'dn', daniel: 'dn',
  os: 'os', oseias: 'os', oséias: 'os',
  jl: 'jl', joel: 'jl',
  am: 'am', amos: 'am', amós: 'am',
  ob: 'ob', obadias: 'ob',
  jn: 'jn', jonas: 'jn',
  mq: 'mq', miqueias: 'mq',
  na: 'na', naum: 'na',
  hc: 'hc', habacuque: 'hc',
  sf: 'sf', sofonias: 'sf',
  ag: 'ag', ageu: 'ag',
  zc: 'zc', zacarias: 'zc',
  ml: 'ml', malaquias: 'ml',
  mt: 'mt', mateus: 'mt',
  mc: 'mc', marcos: 'mc',
  lc: 'lc', lucas: 'lc',
  atos: 'atos', at: 'atos',
  rm: 'rm', romanos: 'rm',
  '1co': '1co', '1corintios': '1co', '1coríntios': '1co',
  '2co': '2co', '2corintios': '2co', '2coríntios': '2co',
  gl: 'gl', galatas: 'gl', gálatas: 'gl',
  ef: 'ef', efesios: 'ef', efésios: 'ef',
  fp: 'fp', filipenses: 'fp',
  cl: 'cl', colossenses: 'cl',
  '1ts': '1ts', '1tessalonicenses': '1ts',
  '2ts': '2ts', '2tessalonicenses': '2ts',
  '1tm': '1tm', '1timoteo': '1tm', '1timóteo': '1tm',
  '2tm': '2tm', '2timoteo': '2tm', '2timóteo': '2tm',
  tt: 'tt', tito: 'tt',
  fm: 'fm', filemom: 'fm', filemon: 'fm',
  hb: 'hb', hebreus: 'hb',
  tg: 'tg', tiago: 'tg',
  '1pe': '1pe', '1pedro': '1pe',
  '2pe': '2pe', '2pedro': '2pe',
  '1jo': '1jo', '1joao': '1jo', '1joão': '1jo',
  '2jo': '2jo', '2joao': '2jo', '2joão': '2jo',
  '3jo': '3jo', '3joao': '3jo', '3joão': '3jo',
  jd: 'jd', judas: 'jd',
  ap: 'ap', apocalipse: 'ap'
};

const state = {
  dailyVerse: null,
  lookupVerse: null
};

document.addEventListener('DOMContentLoaded', () => {
  loadDailyVerse();
  document.getElementById('copy-daily').addEventListener('click', () => copyVerse(state.dailyVerse));
  document.getElementById('lookup-form').addEventListener('submit', handleLookup);
});

async function loadDailyVerse() {
  try {
    const payload = await getJson(`${API_BASE}/versions/${VERSION}/verse-of-the-day`);
    state.dailyVerse = payload.data;
    renderVerse(document.getElementById('daily-verse'), state.dailyVerse);
    document.getElementById('open-daily').href = readerUrl(state.dailyVerse);
  } catch (error) {
    document.getElementById('daily-verse').innerHTML = '<p>Não foi possível carregar o versículo agora.</p>';
  }
}

async function handleLookup(event) {
  event.preventDefault();
  const result = document.getElementById('lookup-result');
  const input = document.getElementById('lookup-input');
  const parsed = parseReference(input.value);

  if (!parsed) {
    result.hidden = false;
    result.innerHTML = '<p>Use um formato como <strong>jo 3:16</strong> ou <strong>sl 23</strong>.</p>';
    return;
  }

  result.hidden = false;
  result.innerHTML = '<p>Buscando referência...</p>';

  try {
    const payload = await getJson(`${API_BASE}/versions/${VERSION}/books/${parsed.book}/chapters/${parsed.chapter}`);
    const verse = pickVerse(payload.data, parsed.verse);
    state.lookupVerse = verse;
    result.innerHTML = `
      <p>${escapeHtml(verse.text)}</p>
      <strong>${escapeHtml(verse.reference)} · ${VERSION}</strong>
      <div class="actions">
        <button id="copy-lookup" type="button">Copiar</button>
        <a href="${readerUrl(verse)}" target="_blank" rel="noreferrer">Abrir no leitor</a>
      </div>
    `;
    document.getElementById('copy-lookup').addEventListener('click', () => copyVerse(state.lookupVerse));
  } catch (error) {
    result.innerHTML = '<p>Não encontrei essa referência. Tente abreviar o livro, por exemplo: <strong>jo 3:16</strong>.</p>';
  }
}

function parseReference(value) {
  const normalized = value.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const match = normalized.match(/^([1-3]?\s?[a-z]+)\s+(\d{1,3})(?::(\d{1,3}))?$/);
  if (!match) {
    return null;
  }

  const rawBook = match[1].replace(/\s+/g, '');
  const book = BOOK_ALIASES[rawBook];
  if (!book) {
    return null;
  }

  return {
    book,
    chapter: Number(match[2]),
    verse: match[3] ? Number(match[3]) : null
  };
}

function pickVerse(chapterData, requestedVerse) {
  if (!requestedVerse) {
    const first = chapterData.verses[0];
    return {
      ...first,
      reference: chapterData.reference,
      version: chapterData.version,
      book: chapterData.book,
      chapter: chapterData.chapter.number
    };
  }

  const verse = chapterData.verses.find((item) => Number(item.verse) === requestedVerse);
  if (!verse) {
    throw new Error('verse_not_found');
  }

  return {
    ...verse,
    reference: `${chapterData.book.name} ${chapterData.chapter.number}:${verse.verse}`,
    version: chapterData.version,
    book: chapterData.book,
    chapter: chapterData.chapter.number
  };
}

async function getJson(url) {
  const response = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!response.ok) {
    throw new Error(`HTTP ${response.status}`);
  }

  return response.json();
}

function renderVerse(container, verse) {
  container.innerHTML = `
    <p>${escapeHtml(verse.text)}</p>
    <footer>${escapeHtml(verse.reference)} · ${escapeHtml(verse.version || VERSION)}</footer>
  `;
}

async function copyVerse(verse) {
  if (!verse) {
    return;
  }

  await navigator.clipboard.writeText(`${verse.text}\n${verse.reference} · ${verse.version || VERSION}\nBIBLIAAPI`);
}

function readerUrl(verse) {
  const version = verse.version || VERSION;
  const book = verse.book?.abbrev || verse.book?.id || 'jo';
  const chapter = verse.chapter || 3;
  const verseNumber = verse.verse ? `#v${verse.verse}` : '';

  return `${SITE_BASE}/biblia/${version}/${book}/${chapter}${verseNumber}`;
}

function escapeHtml(value) {
  return String(value || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
