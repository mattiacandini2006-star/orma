panel.plugin("orma/blocks", {
  blocks: {
    "orma-page-opening": {
      template: `
        <div class="k-block-orma-opening" @click="open">
          <div class="k-block-orma-opening-title">
            {{ content.title || "APERTURA PAGINA (TITOLO PAGINA)" }}
          </div>
        </div>
      `
    },
    "orma-archive-grid": {
      computed: {
        sourceLabel() {
          const picked = this.content.source || this.content.parent;
          if (picked && picked.length) {
            return picked[0].text || "Archivio";
          }
          return "Archivio";
        }
      },
      template: `
        <div class="k-block-orma-archive-grid" @click="open">
          <div class="k-block-orma-archive-grid-header">
            Griglia Archivio (4 colonne) — {{ sourceLabel }}
          </div>
          <div class="k-block-orma-archive-grid-tiles">
            <div class="k-block-orma-archive-grid-tile" v-for="n in 4" :key="n">
              <div class="k-block-orma-archive-grid-thumb"></div>
              <div class="k-block-orma-archive-grid-line"></div>
              <div class="k-block-orma-archive-grid-line is-short"></div>
            </div>
          </div>
        </div>
      `
    },
    "orma-archive-menu": {
      computed: {
        corsiCount() {
          const p = Array.isArray(this.content.corsi_primo) ? this.content.corsi_primo.length : 0;
          const s = Array.isArray(this.content.corsi_secondo) ? this.content.corsi_secondo.length : 0;
          const t = Array.isArray(this.content.corsi_terzo) ? this.content.corsi_terzo.length : 0;
          return p + s + t;
        }
      },
      template: `
        <div class="k-block-orma-archive-menu" @click="open">
          <div class="k-block-orma-archive-menu-bar">
            <span>A.A.</span>
            <span>ANNO</span>
            <span>SEZIONE</span>
            <span class="is-right">CORSO ({{ corsiCount }})</span>
          </div>
          <div class="k-block-orma-archive-menu-meta">
            <span>{{ content.aa || "2025/26, 2026/27" }}</span>
            <span>{{ content.anno || "PRIMO, SECONDO, TERZO" }}</span>
            <span>{{ content.sezione || "AAAAA, BBBBB" }}</span>
          </div>
        </div>
      `
    },
    "orma-upload-card": {
      template: `
        <div class="k-block-orma-upload-card" @click="open">
          <div class="k-block-orma-upload-card-box">
            <span class="k-block-orma-upload-card-plus">+</span>
          </div>
          <div class="k-block-orma-upload-card-label">
            {{ content.label || "CARICA" }}
          </div>
        </div>
      `
    }
  },
  fields: {
    "orma-navigator-preview": {
      props: {
        label: String,
        help: String,
        enabled: {
          type: Boolean,
          default: true
        },
        separator: {
          type: String,
          default: ">"
        }
      },
      data() {
        return {
          accentColors: ["#3D4DF3", "#F84A25", "#FFE733"],
          hoveredIndex: null,
          hoverColor: null,
          lastColor: null,
          sampleItems: ["HOME", "ARCHIVIO", "PROGETTO"]
        };
      },
      computed: {
        liveValues() {
          if (
            this.$panel &&
            this.$panel.content &&
            typeof this.$panel.content.version === "function"
          ) {
            return this.$panel.content.version("changes") || {};
          }
          return {};
        },
        isEnabled() {
          const val = this.liveValues.navigatorenabled;
          if (typeof val === "boolean") {
            return val;
          }
          if (val === "true" || val === "false") {
            return val === "true";
          }
          return this.enabled !== false;
        },
        activeSeparator() {
          const val = this.liveValues.navigatorseparator;
          if (typeof val === "string" && val.trim() !== "") {
            return val.trim();
          }
          return (this.separator || ">").trim() || ">";
        }
      },
      methods: {
        onEnter(index) {
          const pool = this.lastColor
            ? this.accentColors.filter((c) => c !== this.lastColor)
            : this.accentColors;
          const nextColor = pool[Math.floor(Math.random() * pool.length)];
          this.lastColor = nextColor;
          this.hoverColor = nextColor;
          this.hoveredIndex = index;
        },
        onLeave() {
          this.hoveredIndex = null;
          this.hoverColor = null;
        }
      },
      template: `
        <k-field :label="label" :help="help" class="k-orma-navigator-preview-field">
          <div class="k-orma-navigator-stage" :class="{ 'is-disabled': !isEnabled }">
            <div class="k-orma-navigator-header">
              <span class="k-orma-navigator-logo">ORMA</span>
              <span class="k-orma-navigator-menu">
                <span>LIBRERIA</span>
                <span>ABOUT</span>
                <span>RISMA</span>
                <span>ARCHIVIO</span>
              </span>
            </div>
            <div class="k-orma-navigator-fade">
              <div class="k-orma-navigator-bar" v-if="isEnabled">
                <template v-for="(item, index) in sampleItems">
                  <span
                    v-if="index > 0"
                    :key="'sep-' + index"
                    class="k-orma-navigator-sep"
                  >{{ activeSeparator }}</span>
                  <span
                    :key="'item-' + index"
                    class="k-orma-navigator-item"
                    :class="{ 'is-hovered': hoveredIndex === index }"
                    :style="hoveredIndex === index ? { color: hoverColor } : null"
                    @mouseenter="onEnter(index)"
                    @mouseleave="onLeave"
                  >{{ item }}</span>
                </template>
              </div>
              <div class="k-orma-navigator-off" v-else>
                Navigatore disattivato
              </div>
            </div>
          </div>
        </k-field>
      `
    }
  }
});
