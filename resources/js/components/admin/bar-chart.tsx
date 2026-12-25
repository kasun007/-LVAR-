import { useId, useState } from 'react';

type Bar = { label: string; value: number; display: string };

const HEIGHT = 220;
const AXIS_WIDTH = 72;
const LABEL_HEIGHT = 28;

/** A tidy step for four gridlines, such as 10,000, so labels read 10k, 20k, 30k, 40k. */
function niceStep(max: number): number {
    if (max <= 0) {
        return 1;
    }

    const raw = max / 4;
    const magnitude = 10 ** Math.floor(Math.log10(raw));
    const multiple =
        [1, 2, 5, 10].find((candidate) => candidate * magnitude >= raw) ?? 10;

    return multiple * magnitude;
}

/**
 * ADM-9: a single-series bar chart in plain charcoal with labelled axes
 * (DESIGN section 10). One series, so no legend; the title names it. Each bar
 * shows its value on hover or focus, and the same figures are in a table.
 */
export function BarChart({
    title,
    bars,
    axisLabel,
    formatTick,
}: {
    title: string;
    bars: Bar[];
    axisLabel: string;
    formatTick: (value: number) => string;
}) {
    const [active, setActive] = useState<number | null>(null);
    const titleId = useId();
    const step = niceStep(Math.max(0, ...bars.map((bar) => bar.value)));
    const max = step * 4;
    const ticks = [0, 1, 2, 3, 4].map((index) => index * step);
    const slot = bars.length > 0 ? 100 / bars.length : 100;
    // Label only some days when there are many, so labels never collide.
    const labelEvery = Math.max(1, Math.ceil(bars.length / 10));
    const shown = active === null ? null : bars[active];

    return (
        <figure aria-labelledby={titleId} className="grid gap-s3">
            <figcaption
                id={titleId}
                className="flex items-baseline justify-between gap-s4"
            >
                <span className="text-ui">{title}</span>
                <span
                    aria-live="polite"
                    className="text-small text-ink-muted tabular-nums"
                >
                    {shown
                        ? `${shown.label}: ${shown.display}`
                        : 'Hover or focus a bar for its value'}
                </span>
            </figcaption>
            <div className="relative" style={{ height: HEIGHT + LABEL_HEIGHT }}>
                {/* Value axis and recessive gridlines. */}
                <div
                    className="absolute inset-y-0 left-0"
                    style={{ width: AXIS_WIDTH, height: HEIGHT }}
                    aria-hidden="true"
                >
                    {ticks.map((tick) => (
                        <span
                            key={tick}
                            className="absolute right-s2 -translate-y-1/2 text-micro text-ink-muted tabular-nums"
                            style={{ top: HEIGHT - (tick / max) * HEIGHT }}
                        >
                            {formatTick(tick)}
                        </span>
                    ))}
                </div>
                <div
                    className="absolute top-0 right-0"
                    style={{ left: AXIS_WIDTH, height: HEIGHT }}
                >
                    {ticks.map((tick) => (
                        <i
                            key={tick}
                            aria-hidden="true"
                            className={
                                tick === 0
                                    ? 'absolute inset-x-0 h-px bg-edge'
                                    : 'absolute inset-x-0 h-px bg-hairline'
                            }
                            style={{ top: HEIGHT - (tick / max) * HEIGHT }}
                        />
                    ))}
                    <ul
                        className="absolute inset-0 flex items-end"
                        aria-label={title}
                    >
                        {bars.map((bar, index) => (
                            <li
                                key={bar.label}
                                className="relative flex h-full flex-col justify-end"
                                style={{ width: `${slot}%` }}
                            >
                                <button
                                    type="button"
                                    aria-label={`${bar.label}: ${bar.display}`}
                                    onMouseEnter={() => setActive(index)}
                                    onMouseLeave={() => setActive(null)}
                                    onFocus={() => setActive(index)}
                                    onBlur={() => setActive(null)}
                                    className="flex h-full items-end px-px focus-visible:outline-offset-0"
                                >
                                    <span
                                        className={
                                            active === index
                                                ? 'block w-full bg-black'
                                                : 'block w-full bg-charcoal'
                                        }
                                        style={{
                                            height: `${(bar.value / max) * 100}%`,
                                            minHeight: bar.value > 0 ? 2 : 0,
                                        }}
                                    />
                                </button>
                                {index % labelEvery === 0 && (
                                    <span
                                        aria-hidden="true"
                                        className="absolute top-full left-1/2 mt-s2 -translate-x-1/2 text-micro whitespace-nowrap text-ink-muted"
                                    >
                                        {bar.label}
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
            <p
                className="text-micro text-ink-muted"
                style={{ paddingLeft: AXIS_WIDTH }}
            >
                {axisLabel}
            </p>
        </figure>
    );
}
