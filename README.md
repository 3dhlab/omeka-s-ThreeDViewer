# ThreeDViewer for Omeka S

[![Lab CI](https://github.com/3dhlab/omeka-s-ThreeDViewer/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/3dhlab/omeka-s-ThreeDViewer/actions/workflows/ci.yml)

Explore STL, GLB and glTF models directly in Omeka S. The **3D Humanities Lab** maintains this fork of
[Área de Tecnología Educativa’s ThreeDViewer](https://github.com/ateeducacion/omeka-s-ThreeDViewer).
The Lab edition adds loading and error feedback, local Meshopt decoding and optional Apple Quick Look for public models.

**[Download the Lab prerelease · 1.1.1-beta.1](https://github.com/3dhlab/omeka-s-ThreeDViewer/releases/tag/1.1.1-beta.1)**
 · [Install, upgrade or roll back](docs/lab-release.md)
 · [Changes](docs/changelog.md)
 · [Report an issue](https://github.com/3dhlab/omeka-s-ThreeDViewer/issues)

The older 1.0.8 release marked **Latest** on this fork mirrors upstream. For the current stable upstream edition,
see [upstream releases](https://github.com/ateeducacion/omeka-s-ThreeDViewer/releases/latest).
[Try the upstream demo](https://ateeducacion.github.io/omeka-s-playground/?blueprint=https%3A%2F%2Fraw.githubusercontent.com%2Fateeducacion%2Fomeka-s-ThreeDViewer%2Frefs%2Fheads%2Fmain%2Fblueprint.json) to explore the original viewer.

![ThreeDViewer in Omeka S](https://raw.githubusercontent.com/3dhlab/omeka-s-ThreeDViewer/1.1.1-beta.1/.github/assets/screenshot.png)

## Features

- View 3D models (STL and GLB formats) directly in the browser
- Interactive controls for rotating, zooming, and panning 3D models
- Fullscreen and compact interaction-help controls for GLB/glTF models in the model-viewer renderer
- [Apple Quick Look](docs/apple-quick-look.md) for public GLB models with a paired USDZ on supported iPhones and iPads
- Customizable display options including background color
- Optional auto-rotation for better visualization
- Grid display option for better spatial reference
- Lighting fixed to the model (default) or to the viewer, so turning a model brings its shadowed side into the light
- A choice of up axis for STL files (Y or Z), so STL models show the same way up with either library
- Configurable lighting: overall brightness, and an optional light rig (an ambient light plus up to four lights, each
  with its own colour, strength and direction) built the same way in every viewer
- Per-site lighting: each site can override the module's lighting settings
- Optional lighting controls on every viewer, so visitors can change each light's colour, strength and direction
- Toggle between the original Three.js/model-viewer pipeline and an experimental Babylon.js renderer
- Babylon.js renderer with configurable cameras, lighting, and WebXR support

## Requirements

This development branch targets Omeka S 4.x and PHP 8.3 or later in the 8.x series. PHP 8.4 is recommended.
For a published release, check the requirements for that version before installing or activating it.
Omeka S checks the module’s Omeka version constraint but does not check the PHP requirement when installing from a ZIP.

## Installation

Test the prerelease on a separate copy first. Follow the [installation guide](docs/lab-release.md) for checksums, backups and upgrades.

1. Download the versioned module ZIP and checksum from the [Lab prerelease](https://github.com/3dhlab/omeka-s-ThreeDViewer/releases/tag/1.1.1-beta.1). GitHub’s automatic source archives are for development.
2. Extract the ZIP into your Omeka S `modules` directory. The module files must be directly inside `modules/ThreeDViewer`, with `Module.php` at `modules/ThreeDViewer/Module.php`.
3. Log in to the Omeka S admin panel as a Global Administrator and navigate to Modules.
4. Click "Install" next to ThreeDViewer.

See the Omeka S user manual for more on [installing modules](https://omeka.org/s/docs/user-manual/modules/#installing-modules).

## Usage

1. Upload STL or GLB files to your Omeka S items as you would any other media file
2. When viewing an item with a 3D model, the model will automatically be displayed in an interactive viewer
3. Use your mouse to:
   - Left-click and drag to rotate the model
   - Right-click and drag to pan
   - Scroll to zoom in and out
4. The module settings allow administrators to choose the default viewing library. Select the legacy Three.js/model-viewer
   stack for the original experience or opt into Babylon.js for advanced camera behaviour, lighting presets, optional
   environment ground/skybox, WebXR (VR/AR) support, and an inspector toolbar for fine-tuning scenes on demand.
5. **STL up axis**: STL files don't record which way is up, and by default the two libraries assume different axes
   (Three.js: Y, Babylon.js: Z), so an STL model upright in one lies on its back in the other. *Keep current
   behaviour* (the default) leaves both as they are. *Y up* or *Z up* shows STL models that way up with either
   library; Z up is the usual convention for 3D printing and CAD. The model is turned, never mirrored. GLB and glTF
   files are not affected: glTF defines Y as up.
6. The lighting settings, after *Lighting* in the module settings:
   - **Brightness** multiplies every light (in model-viewer, it sets the exposure).
   - **Lights**: *Viewer default* keeps each viewer's own lighting. *Custom* builds the same light rig in every viewer:
     an ambient light and 1–4 lights, each with a colour, a strength, a direction (degrees round the model from the
     viewer's side, positive to the right) and a height (degrees from level, -90 underneath to 90 overhead).
     model-viewer has no lamps, so there the rig is painted into the environment image that lights the model.
   - **model-viewer environment** (with *Viewer default*): model-viewer's own, `neutral`, `legacy`, or an image URL.
   - **model-viewer shadow strength** and **softness** (with either *Lights* setting): the shadow under GLB/glTF
     models. A strength of 0, the default, draws none, but model-viewer then shows any shadow baked into the model.
     model-viewer shows either whatever the lights, so both are hidden while lights shine on the model but none
     from above. The shadow is either fully shown or hidden, never faded. Only lights with a strength above 0 count;
     the ambient light never does. One such light above level, however weak, shows the shadow at full strength,
     however low the light. The shadow is hidden while every light that counts is below or level with the model,
     including once the camera has turned lights fixed to the viewer or the lighting controls have moved them. So a
     light above at strength 0 and one below at 0.8 hide it. With no light shining, such as with only the ambient
     light or a brightness of 0, the shadow stays: an ambient-only rig keeps its shadow, and adding a light below
     with a strength above 0, with none above, hides it. As the lighting controls repaint a rig, the shadow follows
     the lighting on screen, changing as each repaint is shown. With *Viewer default*, the shadow is hidden only once
     model-viewer's own light is below -74°: until then, some side panel of its `neutral` room, 16–39° up, can still
     light the model from above. This is set from the `neutral` room and applies the same to `legacy` and custom
     images. Only the lighting controls can move that light, and only with a model-viewer version that can turn its
     environment. A light's height here is its height in the scene: with lights fixed to the viewer, turning the
     camera counts; with lights fixed to the model, the controls show heights as seen from the camera, so with the
     camera looking down the slider value alone isn't it.
   Settings that don't apply are hidden: the light rig until *Lights* is *Custom*, each light beyond *Number of
   lights*, the custom environment URL until *Custom image* is chosen, and the model-viewer or Babylon.js settings
   while the other library is selected (in a site's settings, the module's library). The settings after the general
   ones are grouped: *Lighting for every viewer*, the custom light rig (set in under *Lights*, one group per light),
   then model-viewer's and Babylon.js's own.
7. **Show lighting controls on viewers** (off by default) adds a *Lighting* button (a sun) to every viewer's toolbar.
   It opens a panel with a row for each of the scene's lights, showing its colour and strength; the row opens onto
   the light's direction and height, as the light allows. The panel also has *Fixed to the model / Fixed to the
   viewer*, *Reset* and *Close*; Escape or a click outside it also closes it, while dragging the model leaves it open.
   Directions and heights are as seen from where the camera is: fixed to the model, the lights turn with the model
   as you turn it, and the sliders follow them round (a height goes below 0 once you look down on a low light).
   Changes affect only that viewer and are never stored: reloading the page restores the configured lighting. Each
   site can show or hide the controls whatever the module setting.
   Unlike the Babylon.js toolbar, which embeds the Babylon.js Inspector (a developer tool, for that viewer only), the
   panel shows only the lights, the same way in all three viewers.
8. Each site can override the lighting settings in its own settings, under *3D viewer lighting* and the groups after
   it. A field left as
   *Use the module setting* (or blank) keeps the module's value. The light rig is overridden whole: a site uses the
   module's lights, each viewer's default lights, or a complete rig of its own.

### When a model fails to load

Each viewer shows its own loading or error message. Check that the file opens with the visitor's
permissions and that its contents match its extension. For glTF, check the referenced buffers and
textures too. A self-contained GLB can avoid missing files. If a viewer reports an unsupported
extension, export the model without that extension. Some loaders report only a general failure.

The default model-viewer loads a local decoder when a GLB or glTF requires
`EXT_meshopt_compression`. Models with an uncompressed fallback use it directly. If the browser
or site policy blocks WebAssembly, provide an uncompressed GLB for viewing.

## Local Development with Docker

This repository includes a **Makefile** and a `docker-compose.yml` for quick local development using [erseco/alpine-omeka-s](https://github.com/erseco/alpine-omeka-s).

### Quick start

```bash
make up
```

Then open [http://localhost:8080](http://localhost:8080).

The stack uses the image `erseco/alpine-omeka-s:4.2` and stores the data in a SQLite file in the `omekas_data` volume, so there is no database service. SQLite support is experimental and for development only.
`blueprint.json` is the same file as the Omeka S Playground: on the first start it installs Omeka S from its `install` block (title, locale, timezone, administrator), and on every start it applies the rest (users, this module, the demo site, sample items).
To start again from scratch, run `make clean`.

### Sample data

`blueprint.json` creates the sample items, in Docker and in the Playground alike: four remote 3D models (three GLB from the Khronos glTF samples and one STL) in the *ThreeDViewer Samples* item set, and three items with an image each. Existing items (matched by title) are not created again.

### Preconfigured users

Use these sample accounts only in an isolated local demo. Keep the development stack off public networks.

| Email                                                   | Role         | Password        |
| ------------------------------------------------------- | ------------ | --------------- |
| [admin@example.com](mailto:admin@example.com)           | global_admin | password        |
| [editor@example.com](mailto:editor@example.com)         | editor       | 1234            |

The **ThreeDViewer module** is automatically enabled, so you can start testing right away.

### Useful Make commands

* `make up` – Start Docker containers in interactive mode
* `make upd` – Start in detached mode (background)
* `make down` – Stop and remove containers
* `make clean` – Stop containers and remove volumes (start from scratch)
* `make shell` – Open a shell inside the Omeka S container
* `make lint` – Run PHP_CodeSniffer
* `make fix` – Auto-fix coding style issues
* `make package VERSION=1.2.3` – Build the committed module ZIP and SHA-256 checksum with Git and Python 3.9+
* `make test` – Run PHPUnit tests

Run `make help` for a full list.

## Coverage

Run `make test-coverage` with PCOV or Xdebug enabled. CI measures `Module.php` and all PHP files in `src/`, requires at least 90% line coverage, and uploads the Clover report to Codecov using GitHub OIDC. Codecov requires 90% for both project and patch coverage.
