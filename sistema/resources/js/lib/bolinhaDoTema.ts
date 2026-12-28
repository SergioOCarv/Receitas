// Os pixels da lua e do sol do botão de tema: Biblioteca-Codigos, BIB-012 · botao-tema-bolinha v1.0.0.
// Só o desenho e a animação; quem decide o tema é o composables/useAppearance.ts, e o estilo, o css/botao-tema-bolinha.css.
import type { Tema } from '../composables/useAppearance.ts';

interface Ponto {
    x: number;
    y: number;
    /** Opacidade. */
    a: number;
}
interface Particula extends Ponto {
    /** 1 é a cor da noite; 0, a do dia. */
    noite: number;
}

/** O desenho ocupa uma grade de 17 x 17 pixels, em 60% da bolinha. */
const GRADE = 17;
const AREA = 0.6;
/** Para onde o brilho aponta. */
const ANGULOS: Record<Tema, number> = { escuro: 225, claro: 100 };
export const DURACAO = 700;
const CORES = { noite: [244, 245, 255], dia: [53, 48, 47] };

function lua(): Ponto[] {
    const pontos: Ponto[] = [];
    for (let y = 0; y < GRADE; y++) {
        for (let x = 0; x < GRADE; x++) {
            if (Math.hypot(x - 7, y - 9) > 6.4) continue;
            if (Math.hypot(x - 10.6, y - 6.6) > 4.9) pontos.push({ x, y, a: 1 });
            else if ((x + y) % 2 === 0) pontos.push({ x, y, a: 0.22 }); // sombra quadriculada
        }
    }
    const estrelas = [[14, 1, 1], [13, 1, 0.7], [15, 1, 0.7], [14, 0, 0.7], [14, 2, 0.7], [10, 0, 0.55], [16, 6, 0.65]];
    return [...pontos, ...estrelas.map(([x, y, a]) => ({ x, y, a }))];
}

function sol(): Ponto[] {
    const pontos: Ponto[] = [];
    for (let y = 0; y < GRADE; y++) {
        for (let x = 0; x < GRADE; x++) {
            if (Math.hypot(x - 8, y - 8) <= 3.7) pontos.push({ x, y, a: 1 });
        }
    }
    for (const [dx, dy] of [[1, 0], [-1, 0], [0, 1], [0, -1], [1, 1], [-1, 1], [1, -1], [-1, -1]]) {
        for (const p of dx && dy ? [4, 5] : [6, 7]) pontos.push({ x: 8 + dx * p, y: 8 + dy * p, a: 0.75 });
    }
    return pontos;
}

const DESENHOS: Record<Tema, Ponto[]> = { escuro: lua(), claro: sol() };
const TOTAL = Math.max(DESENHOS.escuro.length, DESENHOS.claro.length);

/** Onde cada partícula fica em um desenho. As que sobram se sobrepõem, invisíveis. */
function destino(tema: Tema, i: number): Particula {
    const desenho = DESENHOS[tema];
    const { x, y, a } = desenho[i % desenho.length];
    return { x, y, a: i < desenho.length ? a : 0, noite: tema === 'escuro' ? 1 : 0 };
}

const suave = (t: number) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const mistura = (a: number, b: number, t: number) => a + (b - a) * t;
const entre0e1 = (t: number) => Math.min(1, Math.max(0, t));

/** Liga o desenho a um botão já montado com as camadas do CSS. */
export function criarBolinha(botao: HTMLElement, tela: HTMLCanvasElement, inicial: Tema) {
    const ctx = tela.getContext('2d', { willReadFrequently: true })!; // o da GPU perdia o desenho na primeira carga
    let particulas = Array.from({ length: TOTAL }, (_, i) => destino(inicial, i));
    let angulo = ANGULOS[inicial];
    let quadro = 0;

    function desenhar() {
        const lado = tela.width;
        if (!lado) return;
        const celula = (lado * AREA) / GRADE;
        const borda = (lado - celula * GRADE) / 2;
        ctx.clearRect(0, 0, lado, tela.height);
        for (const p of particulas) {
            if (p.a < 0.01) continue;
            const cor = CORES.dia.map((dia, i) => Math.round(mistura(dia, CORES.noite[i], p.noite)));
            ctx.fillStyle = `rgba(${cor.join()},${p.a})`;
            ctx.fillRect(borda + p.x * celula, borda + p.y * celula, celula * 0.86, celula * 0.86);
        }
    }

    function ajustar() {
        const escala = window.devicePixelRatio || 1;
        tela.width = Math.round(tela.clientWidth * escala);
        tela.height = Math.round(tela.clientHeight * escala);
        desenhar();
    }

    function animar(novo: Tema) {
        // Parte de onde cada partícula está agora: vale também para o toque no meio da animação.
        const trajetos = particulas.map((p, i) => {
            const giro = Math.random() * Math.PI * 2;
            const raio = 1 + Math.sqrt(Math.random()) * 6;
            return {
                de: { ...p },
                meio: { x: 8 + Math.cos(giro) * raio, y: 8 + Math.sin(giro) * raio },
                para: destino(novo, i),
                atraso: Math.random() * 0.12,
            };
        });
        const inicio = performance.now();

        const passo = (agora: number) => {
            const t = entre0e1((agora - inicio) / DURACAO);
            particulas = trajetos.map(({ de, meio, para, atraso }) => {
                const local = entre0e1((t - atraso) / (1 - 0.12));
                const espalha = local < 0.5;
                const k = suave(espalha ? local * 2 : (local - 0.5) * 2);
                const [origem, fim] = espalha ? [de, meio] : [meio, para];
                return {
                    x: mistura(origem.x, fim.x, k),
                    y: mistura(origem.y, fim.y, k),
                    a: espalha ? mistura(de.a, 0.8, k) : mistura(0.8, para.a, k), // espalhada, fica meio visível
                    noite: mistura(de.noite, para.noite, suave(entre0e1((t - 0.3) / 0.4))), // a cor vira junto com o fundo
                };
            });
            desenhar();
            quadro = t < 1 ? requestAnimationFrame(passo) : 0;
        };
        quadro = requestAnimationFrame(passo);
    }

    const girar = () => botao.style.setProperty('--tb-angulo', `${angulo}deg`);
    const observador = new ResizeObserver(ajustar);
    observador.observe(tela);
    girar();
    ajustar();

    return {
        mostrar(novo: Tema) {
            // Uma volta inteira, sempre no sentido horário, até o ângulo do novo tema.
            angulo += 360 + ((((ANGULOS[novo] - angulo) % 360) + 360) % 360);
            girar();
            cancelAnimationFrame(quadro);
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                particulas = particulas.map((_, i) => destino(novo, i));
                desenhar();
            } else {
                animar(novo);
            }
        },
        desligar() {
            cancelAnimationFrame(quadro);
            observador.disconnect();
        },
    };
}
