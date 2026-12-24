# 3D Humanities Lab changes

## Unreleased

- Incorporated [upstream #80](https://github.com/ateeducacion/omeka-s-ThreeDViewer/pull/80) for developer tooling. The viewer code is unchanged.
- Clarified Lab downloads, support and reporting. Automated builds now carry a separate development version.

## [1.1.1-beta.1](https://github.com/3dhlab/omeka-s-ThreeDViewer/releases/tag/1.1.1-beta.1) · December 23, 2026 · Prerelease

The Lab fork incorporates [upstream 1.1.0](https://github.com/ateeducacion/omeka-s-ThreeDViewer/releases/tag/1.1.0)
from Área de Tecnología Educativa through [#5](https://github.com/3dhlab/omeka-s-ThreeDViewer/pull/5).
The Lab changes since the 1.0.8 release include the following.

- [#6](https://github.com/3dhlab/omeka-s-ThreeDViewer/pull/6) updates the development dependency laminas/laminas-filter to 2.43.1.
- [#7](https://github.com/3dhlab/omeka-s-ThreeDViewer/pull/7) gives each viewer its own loading state and readable error guidance.
- [#8](https://github.com/3dhlab/omeka-s-ThreeDViewer/pull/8) loads a local Meshopt decoder on demand in the default GLB viewer. Plain and optional-fallback models remain usable if decoding is unavailable.
- [#9](https://github.com/3dhlab/omeka-s-ThreeDViewer/pull/9) adds [Apple Quick Look](apple-quick-look.md) for explicit public GLB and USDZ pairs. The GLB remains the ordinary browser preview.
- The Lab builds a reproducible install ZIP and checksum before manual release review.

Check the [compatibility, upload and recovery notes](lab-release.md) before upgrading.
