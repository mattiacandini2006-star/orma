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
        sheetLabel() {
          const raw = (this.content.sheet_url || "").trim();
          if (!raw) {
            return "Nessun Google Sheet collegato";
          }
          const match = raw.match(/\/spreadsheets\/d\/([a-zA-Z0-9_-]{10,})/);
          const id = match ? match[1] : raw;
          return "Google Sheet: " + (id.length > 24 ? id.slice(0, 24) + "…" : id);
        }
      },
      template: `
        <div class="k-block-orma-archive-grid" @click="open">
          <div class="k-block-orma-archive-grid-header">
            Griglia Archivio (4 colonne) — {{ sheetLabel }}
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
    "orma-sheet-status": {
      props: {
        label: String,
        help: String
      },
      data() {
        return {
          loading: false,
          result: null,
          lastCheckedUrl: "",
          debounceTimer: null
        };
      },
      computed: {
        currentSheetUrl() {
          // 1. Kirby drawer reactive state
          const drawerVal =
            this.$panel &&
            this.$panel.drawer &&
            this.$panel.drawer.props &&
            this.$panel.drawer.props.value;
          if (drawerVal && typeof drawerVal.sheet_url === "string") {
            return drawerVal.sheet_url.trim();
          }

          // 2. Fallback: risale i componenti padre (k-fieldset / k-form)
          let parent = this.$parent;
          while (parent) {
            if (parent.value && typeof parent.value.sheet_url === "string") {
              return parent.value.sheet_url.trim();
            }
            if (parent.values && typeof parent.values.sheet_url === "string") {
              return parent.values.sheet_url.trim();
            }
            parent = parent.$parent;
          }

          return "";
        },
        mappedList() {
          if (!this.result || !this.result.mappedColumns) {
            return [];
          }
          const labels = {
            title: "Titolo",
            students: "Studenti",
            aa: "A.A.",
            anno: "Anno",
            sezione: "Sezione",
            corso: "Corso",
            photos: "Foto",
            description: "Descrizione",
            instagram: "Instagram",
            email: "Email"
          };
          return Object.entries(this.result.mappedColumns)
            .filter(([k]) => labels[k])
            .map(([k, v]) => ({ key: labels[k], header: v }));
        }
      },
      watch: {
        currentSheetUrl(newVal) {
          if (this.debounceTimer) {
            clearTimeout(this.debounceTimer);
          }
          if (!newVal) {
            this.result = null;
            this.lastCheckedUrl = "";
            return;
          }
          if (newVal === this.lastCheckedUrl) {
            return;
          }
          this.debounceTimer = setTimeout(() => {
            this.checkSheet();
          }, 600);
        }
      },
      mounted() {
        if (this.currentSheetUrl) {
          this.checkSheet();
        }
      },
      beforeDestroy() {
        if (this.debounceTimer) {
          clearTimeout(this.debounceTimer);
        }
      },
      methods: {
        async checkSheet() {
          const url = this.currentSheetUrl;
          if (!url) {
            this.result = {
              ok: false,
              error: "Inserisci prima il link o l'ID del Google Sheet qui sopra."
            };
            return;
          }
          this.loading = true;
          this.lastCheckedUrl = url;
          try {
            const res = await this.$api.post("orma/sheet-check", {
              sheet_url: url
            });
            this.result = res;
          } catch (err) {
            this.result = {
              ok: false,
              error: (err && err.message) || "Errore durante la verifica dello sheet."
            };
          } finally {
            this.loading = false;
          }
        }
      },
      template: `
        <k-field :label="label" :help="help" class="k-orma-sheet-status-field">
          <div class="k-orma-sheet-box">
            <div class="k-orma-sheet-topbar">
              <div class="k-orma-sheet-badge" :class="{
                'is-ok': !loading && result && result.ok,
                'is-err': !loading && result && !result.ok,
                'is-idle': loading || !result
              }">
                <span v-if="loading">Verifica connessione allo sheet…</span>
                <span v-else-if="result && result.ok">
                  ✓ Connesso — {{ result.rowCount }} {{ result.rowCount === 1 ? 'progetto letto' : 'progetti letti' }}
                  <span v-if="result.checkedAt" class="k-orma-sheet-time">({{ result.checkedAt }})</span>
                </span>
                <span v-else-if="result && !result.ok">✕ Errore connessione</span>
                <span v-else>In attesa di un link Google Sheet</span>
              </div>
              <button
                type="button"
                class="k-orma-sheet-refresh"
                :disabled="loading || !currentSheetUrl"
                @click="checkSheet"
              >
                {{ loading ? 'Controllo…' : 'Ricontrolla' }}
              </button>
            </div>

            <div v-if="result && !result.ok && result.error" class="k-orma-sheet-alert is-error">
              {{ result.error }}
            </div>

            <div v-if="result && result.ok && result.driveMediaWarning" class="k-orma-sheet-alert is-warning">
              {{ result.driveMediaWarning }}
            </div>

            <template v-if="result && result.ok">
              <div v-if="mappedList.length" class="k-orma-sheet-section">
                <div class="k-orma-sheet-section-title">Colonne riconosciute</div>
                <div class="k-orma-sheet-chips">
                  <span v-for="col in mappedList" :key="col.key" class="k-orma-sheet-chip">
                    <strong>{{ col.key }}</strong>: {{ col.header }}
                  </span>
                </div>
              </div>

              <div v-if="result.items && result.items.length" class="k-orma-sheet-section">
                <div class="k-orma-sheet-section-title">
                  Anteprima progetti letti ({{ result.items.length }} di {{ result.rowCount }})
                </div>
                <ul class="k-orma-sheet-list">
                  <li v-for="item in result.items" :key="item.slug" class="k-orma-sheet-row">
                    <span class="k-orma-sheet-row-title">{{ item.title }}</span>
                    <span class="k-orma-sheet-row-meta">
                      {{ [item.students, item.aa, item.anno, item.sezione, item.corso].filter(Boolean).join(' · ') }}
                      · {{ item.mediaCount }} foto
                    </span>
                  </li>
                </ul>
              </div>

              <div v-else class="k-orma-sheet-empty">
                Lo sheet è raggiungibile ma non contiene ancora righe con un titolo progetto.
              </div>
            </template>
          </div>
        </k-field>
      `
    },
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
          sampleItems: ["ORMA", "ARCHIVIO", "PROGETTO"]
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
