<template>
  <div class="rich-editor" :class="{ 'is-fullscreen': isFullscreen }" :style="{ borderColor: token.colorBorder }">
    <div class="toolbar-wrapper" :style="{ background: token.colorFillAlter, borderBottomColor: token.colorBorder }">
      <a-space wrap class="toolbar-container">
        <!-- History -->
        <div class="tool-island">
          <a-tooltip :title="t('undo')"><a-button size="small" type="text" @click="editor.chain().focus().undo().run()" :disabled="!editor?.can().undo()"><template #icon><UndoOutlined /></template></a-button></a-tooltip>
          <a-tooltip :title="t('redo')"><a-button size="small" type="text" @click="editor.chain().focus().redo().run()" :disabled="!editor?.can().redo()"><template #icon><RedoOutlined /></template></a-button></a-tooltip>
        </div>

        <a-divider type="vertical" />

        <!-- Formatting -->
        <div class="tool-island">
          <a-button v-for="item in formatting" :key="item.action"
            size="small"
            :type="editor?.isActive(item.action) ? 'primary' : 'text'"
            @click="item.run"
          >
            <template #icon><component :is="item.icon" /></template>
          </a-button>
          <a-tooltip title="Clear Formatting"><a-button size="small" type="text" @click="editor.chain().focus().unsetAllMarks().clearNodes().run()"><template #icon><ClearOutlined /></template></a-button></a-tooltip>
        </div>

        <a-divider type="vertical" />

        <!-- Structure -->
        <div class="tool-island">
          <a-select size="small" :value="currentHeading" @change="handleHeadingChange" style="width: 110px" :bordered="false">
            <a-select-option value="p">{{ t('paragraph') }}</a-select-option>
            <a-select-option :value="1">H1</a-select-option>
            <a-select-option :value="2">H2</a-select-option>
            <a-select-option :value="3">H3</a-select-option>
          </a-select>
          <a-button size="small" :type="editor?.isActive('bulletList') ? 'primary' : 'text'" @click="editor.chain().focus().toggleBulletList().run()"><template #icon><UnorderedListOutlined /></template></a-button>
          <a-button size="small" :type="editor?.isActive('orderedList') ? 'primary' : 'text'" @click="editor.chain().focus().toggleOrderedList().run()"><template #icon><OrderedListOutlined /></template></a-button>
        </div>

        <a-divider type="vertical" />

        <!-- Extras -->
        <div class="tool-island">
          <a-button size="small" :type="editor?.isActive('blockquote') ? 'primary' : 'text'" @click="editor.chain().focus().toggleBlockquote().run()"><template #icon><CommentOutlined /></template></a-button>
          <a-button size="small" :type="editor?.isActive('codeBlock') ? 'primary' : 'text'" @click="editor.chain().focus().toggleCodeBlock().run()"><template #icon><CodeOutlined /></template></a-button>
          <a-button size="small" type="text" @click="editor.chain().focus().setHorizontalRule().run()"><template #icon><LineOutlined /></template></a-button>
          <a-button size="small" :type="editor?.isActive('link') ? 'primary' : 'text'" @click="setLink"><template #icon><LinkOutlined /></template></a-button>
          <a-button size="small" type="text" @click="addYoutube"><template #icon><YoutubeOutlined /></template></a-button>
        </div>

        <a-divider type="vertical" />

        <!-- View -->
        <div class="tool-island">
          <a-button size="small" type="text" @click="isFullscreen = !isFullscreen">
            <template #icon><FullscreenOutlined v-if="!isFullscreen" /><FullscreenExitOutlined v-else /></template>
          </a-button>
        </div>
      </a-space>
    </div>

    <div class="content-viewport">
      <editor-content :editor="editor" class="editor-content" />
    </div>
    
    <div class="editor-footer" :style="{ borderTopColor: token.colorBorderSecondary }">
      <a-space size="large">
        <span class="stat-badge">{{ wordCount }} WORDS</span>
        <span class="stat-badge">{{ characterCount }} CHARS</span>
      </a-space>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useEditor, EditorContent } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import Link from '@tiptap/extension-link'
import Youtube from '@tiptap/extension-youtube'
import { theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import {
  BoldOutlined, ItalicOutlined, StrikethroughOutlined, CodeOutlined,
  UndoOutlined, RedoOutlined, OrderedListOutlined, UnorderedListOutlined,
  CommentOutlined, LineOutlined, LinkOutlined, YoutubeOutlined,
  ClearOutlined, FullscreenOutlined, FullscreenExitOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({ value: String })
const emit = defineEmits(['update:value'])

const isFullscreen = ref(false)

const editor = useEditor({
  content: props.value,
  extensions: [
    StarterKit,
    Link.configure({ openOnClick: false }),
    Youtube.configure({ width: 640, height: 480 }),
  ],
  onUpdate: ({ editor }) => {
    emit('update:value', editor.getHTML())
  }
})

const formatting = [
  { action: 'bold', icon: BoldOutlined, run: () => editor.value.chain().focus().toggleBold().run() },
  { action: 'italic', icon: ItalicOutlined, run: () => editor.value.chain().focus().toggleItalic().run() },
  { action: 'strike', icon: StrikethroughOutlined, run: () => editor.value.chain().focus().toggleStrike().run() },
  { action: 'code', icon: CodeOutlined, run: () => editor.value.chain().focus().toggleCode().run() },
]

const currentHeading = computed(() => {
  for (let level of [1, 2, 3]) {
    if (editor.value?.isActive('heading', { level })) return level
  }
  return 'p'
})

const handleHeadingChange = (val) => {
  if (val === 'p') editor.value.chain().focus().setParagraph().run()
  else editor.value.chain().focus().toggleHeading({ level: val }).run()
}

const setLink = () => {
  const previousUrl = editor.value.getAttributes('link').href
  const url = window.prompt('URL', previousUrl)
  if (url === null) return
  if (url === '') {
    editor.value.chain().focus().extendMarkRange('link').unsetLink().run()
    return
  }
  editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run()
}

const addYoutube = () => {
  const url = window.prompt('Enter YouTube URL')
  if (url) editor.value.commands.setYoutubeVideo({ src: url })
}

const wordCount = computed(() => (editor.value?.getText() || '').split(/\s+/).filter(word => word.length > 0).length)
const characterCount = computed(() => editor.value?.getText().length || 0)
</script>

<style scoped>
.rich-editor {
  border: 1px solid;
  border-radius: 16px;
  background: v-bind('token.colorBgContainer');
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  flex-direction: column;
  position: relative;
}
.is-fullscreen {
  position: fixed;
  inset: 0;
  z-index: 10000;
  border-radius: 0;
  height: 100vh !important;
}
.toolbar-wrapper {
  padding: 8px 16px;
  border-bottom: 1px solid;
  flex-shrink: 0;
  z-index: 20;
}
.tool-island {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 4px;
  border-radius: 10px;
}
.content-viewport {
  flex-grow: 1;
  overflow-y: auto;
}
.editor-content :deep(.tiptap) {
  padding: 40px;
  min-height: 500px;
  outline: none;
  font-size: 17px;
  line-height: 1.8;
}
.editor-content :deep(p) { margin-bottom: 1.2em; }
.editor-content :deep(h1) { font-size: 2.8em; font-weight: 900; margin-bottom: 0.6em; }
.editor-content :deep(h2) { font-size: 2.2em; font-weight: 800; margin-bottom: 0.5em; }
.editor-content :deep(h3) { font-size: 1.6em; font-weight: 700; margin-bottom: 0.4em; }
.editor-content :deep(blockquote) {
  border-left: 6px solid v-bind('token.colorPrimary');
  padding: 12px 24px;
  background: v-bind('token.colorFillAlter');
  border-radius: 4px 12px 12px 4px;
  font-style: italic;
  margin: 2em 0;
}
.editor-content :deep(iframe) {
  width: 100%;
  aspect-ratio: 16/9;
  border-radius: 12px;
  box-shadow: v-bind('token.boxShadowSecondary');
}
.bubble-menu {
  display: flex;
  padding: 4px;
  border-radius: 8px;
  border: 1px solid v-bind('token.colorBorder');
}
.editor-footer {
  padding: 12px 24px;
  border-top: 1px solid;
  background: v-bind('token.colorFillAlter');
  display: flex;
  justify-content: flex-end;
}
.stat-badge {
  font-size: 10px;
  font-weight: 800;
  color: v-bind('token.colorTextQuaternary');
  letter-spacing: 0.05em;
}
</style>
