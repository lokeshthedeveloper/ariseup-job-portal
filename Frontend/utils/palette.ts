export function hexToRgbVals(hex: string): [number, number, number] {
  if (!hex) return [37, 99, 235];
  const clean = hex.trim().replace(/^#/, '');
  if (!/^[0-9a-fA-F]{3,8}$/.test(clean)) return [37, 99, 235];

  if (clean.length === 3) {
    return [
      parseInt(clean.charAt(0) + clean.charAt(0), 16),
      parseInt(clean.charAt(1) + clean.charAt(1), 16),
      parseInt(clean.charAt(2) + clean.charAt(2), 16),
    ];
  }

  return [
    parseInt(clean.substring(0, 2), 16),
    parseInt(clean.substring(2, 4), 16),
    parseInt(clean.substring(4, 6), 16),
  ];
}

export function mixRgb(
  color1: [number, number, number],
  color2: [number, number, number],
  weight: number,
): string {
  const w = Math.min(Math.max(weight, 0), 1);
  const r = Math.round(color1[0] * (1 - w) + color2[0] * w);
  const g = Math.round(color1[1] * (1 - w) + color2[1] * w);
  const b = Math.round(color1[2] * (1 - w) + color2[2] * w);
  return `${r}, ${g}, ${b}`;
}

export function generatePalette(hex: string): Record<string, string> {
  const base = hexToRgbVals(hex);
  const white: [number, number, number] = [255, 255, 255];
  const black: [number, number, number] = [0, 0, 0];

  return {
    '50': mixRgb(base, white, 0.95),
    '100': mixRgb(base, white, 0.9),
    '200': mixRgb(base, white, 0.7),
    '300': mixRgb(base, white, 0.5),
    '400': mixRgb(base, white, 0.3),
    '500': mixRgb(base, white, 0.1),
    '600': mixRgb(base, black, 0.0),
    '700': mixRgb(base, black, 0.2),
    '800': mixRgb(base, black, 0.4),
    '900': mixRgb(base, black, 0.6),
    '950': mixRgb(base, black, 0.7),
    DEFAULT: mixRgb(base, black, 0.0),
  };
}

export function buildThemeCssVariables(
  primaryColor: string,
  secondaryColor: string,
): Record<string, string> {
  const primaryShades = generatePalette(primaryColor);
  const secondaryShades = generatePalette(secondaryColor);
  const vars: Record<string, string> = {};

  for (const [shade, rgb] of Object.entries(primaryShades)) {
    vars[`--color-primary-${shade}`] = rgb;
  }
  for (const [shade, rgb] of Object.entries(secondaryShades)) {
    vars[`--color-secondary-${shade}`] = rgb;
  }

  return vars;
}
