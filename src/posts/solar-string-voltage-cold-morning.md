---
title: "How to check a solar string's voltage on a cold morning"
description: "The simple calculation every installer should do before connecting a string: cold-morning Voc, the MPPT window and the current limit. With a worked example and Pakistani winter conditions."
seoTitle: "Solar String Voltage Calculation for Cold Mornings, With Example"
seoDescription: "Work out a solar string’s cold-morning Voc, check it against the inverter limit, the MPPT window and the current. Worked example for Pakistani sites."
keywords: "solar string voltage calculator, Voc temperature coefficient, panels in series calculation, inverter max DC voltage, MPPT range"
date: "2026-12-18"
updated: "2026-12-18"
category: "Installer guides"
points:
  - "Panel voltage rises as the temperature falls, so the highest voltage comes on the coldest morning."
  - "Cold-morning Voc of the whole string must stay below the inverter's maximum DC voltage."
  - "The working voltage must also stay inside the MPPT range on hot afternoons."
  - "A two-minute check prevents a damaged inverter and a warranty argument."
faq:
  - q: "Why does a string's voltage go up in winter?"
    a: "Solar cells give a higher open-circuit voltage when they are cold. The datasheet shows how much as a temperature coefficient of Voc, usually around minus 0.25 to minus 0.30 percent per degree Celsius."
  - q: "What temperature should I use for the coldest morning?"
    a: "Use the coldest morning the site sees in a normal year. Around 0 °C suits most of the plains. Use lower figures for hilly areas and places like Quetta, where winter mornings fall below freezing."
---

Every year inverters are damaged by strings that were fine in the afternoon and too high at sunrise in January. The check that prevents it takes two minutes. Here it is, step by step.

## Why cold mornings are the risk

A solar panel's **open-circuit voltage (Voc)** rises as the cells get colder. The label shows Voc at 25 °C. On a clear winter morning, before the panels warm up, the cells can be far colder than that, and the voltage of the whole string goes up with it.

If that voltage is higher than the inverter's **maximum DC input voltage**, the inverter can be damaged, and the maker can refuse the warranty claim.

## The numbers you need

From the **panel label or datasheet**:

- **Voc** at standard conditions, in volts
- **Temperature coefficient of Voc**, in percent per °C (for example −0.28 %/°C)
- **Vmp**, the voltage at maximum power
- **Isc**, the short-circuit current

From the **inverter label or manual**:

- **Maximum DC input voltage**
- **MPPT voltage range**, from and to
- **Maximum short-circuit current per MPPT input**

And one site figure: the **coldest morning temperature**.

## The calculation

**Cold Voc of one panel** = Voc × (1 + |coefficient| × (25 − coldest temperature) ÷ 100)

**Cold Voc of the string** = cold Voc of one panel × panels in series

### A worked example

A 585 W panel with Voc 52.5 V and a coefficient of −0.28 %/°C, on a site where the coldest morning is 0 °C:

- Temperature difference: 25 − 0 = 25 °C
- Rise: 0.28 × 25 = 7 %
- Cold Voc of one panel: 52.5 × 1.07 = 56.2 V
- With **10 panels** in series: 562 V
- With **8 panels** in series: 449 V

On an inverter with a 500 V maximum, 10 panels is **too many**. Eight panels leaves a safe margin.

## Two more checks before you connect

**The MPPT window.** On hot afternoons the voltage falls. The string's working voltage (Vmp × panels in series, lower when hot) should stay above the bottom of the MPPT range, or the inverter will lose power in summer.

**The current.** The string's short-circuit current, times any strings joined in parallel on one input, must stay within the inverter's limit per MPPT input.

## Leave a margin

Labels are rounded, and a freak cold morning happens. Many installers keep the cold-morning voltage a few percent below the inverter's limit rather than right at it. If you are at 97 % of the limit, take one panel off.

## Do it in a minute

Our [free setup check](/free-checks) does this calculation from a photo of the panel and inverter labels, or from typed numbers, and shows the voltage, the MPPT window and the current against the limits. It is free in your account. Always confirm against the makers' datasheets. Cables, fuses and earthing are a separate check.
