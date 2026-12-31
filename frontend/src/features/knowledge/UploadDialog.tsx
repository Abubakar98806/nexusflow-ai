import { useMutation, useQueryClient } from '@tanstack/react-query'
import { FileText, Upload } from 'lucide-react'
import { useDeferredValue, useId, useMemo, useState, type FormEvent } from 'react'
import { Button } from '../../components/ui/Button'
import { Dialog } from '../../components/ui/Dialog'
import { TextArea, TextField } from '../../components/ui/Field'
import { Segmented } from '../../components/ui/Segmented'
import { InlineError } from '../../components/ui/States'
import { api, ApiError } from '../../lib/api'
import { chunkDocument, splitPassage } from '../../lib/chunker'
import { cn } from '../../lib/cn'
import { humanize, plural } from '../../lib/format'
import type { KnowledgeDocument } from '../../lib/types'
import { useAccount } from '../../state/session-context'
import { useToast } from '../../state/toast-context'

const MAX_FILE_BYTES = 8 * 1024 * 1024
const MAX_CONTENT = 400_000
const FILE_NAME = /\.(txt|md|markdown|pdf|docx)$/i
/** Read by the API, so there is no preview before they are added. */
const READ_BY_SERVER = /\.(pdf|docx)$/i

interface UploadDialogProps {
  categories: string[]
  onClose: () => void
  onAdded: (document: KnowledgeDocument) => void
}

export function UploadDialog({ categories, onClose, onAdded }: UploadDialogProps) {
  const { auth, scope } = useAccount()
  const toast = useToast()
  const queryClient = useQueryClient()
  const listId = useId()
  const [source, setSource] = useState<'file' | 'text'>('file')
  const [title, setTitle] = useState('')
  const [category, setCategory] = useState('')
  const [content, setContent] = useState('')
  const [file, setFile] = useState<{ file: File; text: string } | null>(null)
  const [fileProblem, setFileProblem] = useState<string>()
  const [isDragging, setDragging] = useState(false)

  const text = source === 'file' ? (file?.text ?? '') : content
  const previewText = useDeferredValue(text)
  const passages = useMemo(() => chunkDocument(previewText), [previewText])

  const add = useMutation({
    mutationFn: () => api.addKnowledge(auth, source === 'file' ? { title, category, file: file!.file } : { title, category, content }),
    onSuccess: (document) => {
      // Show the document at once; the lists refresh behind it.
      queryClient.setQueriesData<{ data: KnowledgeDocument[] }>({ queryKey: [scope, 'knowledge', { per_page: 100 }] }, (known) =>
        known ? { ...known, data: [document, ...known.data] } : known,
      )
      void queryClient.invalidateQueries({ queryKey: [scope] })
      toast({ tone: 'good', title: 'Document added', detail: `Split into ${plural(document.chunk_count, 'passage')}. The Copilot can use it now.` })
      onAdded(document)
    },
  })

  const errors = add.error instanceof ApiError && add.error.status === 422 ? add.error : null

  const take = async (chosen: File | undefined) => {
    if (!chosen) {
      return
    }
    setFile(null)
    if (!FILE_NAME.test(chosen.name)) {
      setFileProblem('Choose a PDF, Word, text or markdown file. For other formats, paste the text instead.')
      return
    }
    if (chosen.size > MAX_FILE_BYTES) {
      setFileProblem('This file is larger than 8 MB. Split it into smaller documents.')
      return
    }

    const isReadLater = READ_BY_SERVER.test(chosen.name)
    const read = isReadLater ? '' : await chosen.text()
    if (!isReadLater && !read.trim()) {
      setFileProblem('This file has no text in it.')
      return
    }
    setFileProblem(undefined)
    setFile({ file: chosen, text: read })
    setTitle((current) => current || humanize(chosen.name.replace(FILE_NAME, '').replace(/[-_]+/g, ' ')))
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()
    if (source === 'file' && !file) {
      setFileProblem('Choose a file first.')
      return
    }
    add.mutate()
  }

  return (
    <Dialog
      kind="modal"
      wide
      title="Add document"
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" form={`${listId}-form`} busy={add.isPending}>
            Add document
          </Button>
        </>
      }
    >
      <div className="grid gap-6 md:grid-cols-2">
        <form id={`${listId}-form`} onSubmit={submit} className="space-y-4">
          {add.error && !errors && <InlineError error={add.error} />}
          <Segmented
            label="Source"
            value={source}
            onChange={setSource}
            options={[
              { value: 'file', label: 'Upload a file' },
              { value: 'text', label: 'Paste text' },
            ]}
          />
          {source === 'file' ? (
            <div>
              <label
                onDragOver={(event) => {
                  event.preventDefault()
                  setDragging(true)
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={(event) => {
                  event.preventDefault()
                  setDragging(false)
                  void take(event.dataTransfer.files[0])
                }}
                className={cn(
                  'grid h-36 cursor-pointer place-items-center rounded-lg border border-dashed px-4 text-center text-sm focus-within:outline-2 focus-within:outline-accent',
                  isDragging ? 'border-accent bg-accent-soft' : 'border-line-2 hover:bg-plane',
                )}
              >
                <input type="file" accept=".pdf,.docx,.txt,.md,.markdown" className="sr-only" onChange={(event) => void take(event.target.files?.[0])} />
                {file ? (
                  <span className="flex items-center gap-2 font-medium">
                    <FileText className="size-4 text-ink-3" aria-hidden /> {file.file.name}
                  </span>
                ) : (
                  <span>
                    <Upload className="mx-auto mb-2 size-5 text-ink-3" aria-hidden />
                    <span className="font-medium">Drop a file here or choose one</span>
                    <span className="mt-0.5 block text-ink-3">PDF, Word, text or markdown, up to 8 MB</span>
                  </span>
                )}
              </label>
              {(fileProblem || errors?.field('file')) && <p className="mt-1.5 text-[0.8125rem] text-bad">{fileProblem ?? errors?.field('file')}</p>}
            </div>
          ) : (
            <TextArea
              label="Text"
              required
              rows={9}
              maxLength={MAX_CONTENT}
              value={content}
              onChange={(event) => setContent(event.target.value)}
              error={errors?.field('content')}
              hint="Markdown headings help the Copilot find the right section."
            />
          )}
          <TextField label="Title" required maxLength={180} value={title} onChange={(event) => setTitle(event.target.value)} error={errors?.field('title')} />
          <TextField
            label="Category"
            required
            maxLength={60}
            list={listId}
            placeholder="Policy, SLA, Pricing"
            value={category}
            onChange={(event) => setCategory(event.target.value)}
            error={errors?.field('category')}
          />
          <datalist id={listId}>
            {categories.map((name) => (
              <option key={name} value={name} />
            ))}
          </datalist>
        </form>

        <section aria-label="Preview" className="flex min-h-48 flex-col rounded-lg bg-plane p-4 md:max-h-[27rem]">
          <h3 className="text-sm font-semibold">{passages.length > 0 ? `Splits into ${plural(passages.length, 'passage')}` : 'Preview'}</h3>
          {passages.length === 0 ? (
            <p className="mt-1 text-sm text-ink-3">
              {source === 'file' && file
                ? 'The text of this file is read when you add it. You can check every passage afterwards.'
                : "You'll see here how the document is split before you add it."}
            </p>
          ) : (
            <ol className="mt-3 min-h-0 flex-1 space-y-2 overflow-y-auto">
              {passages.slice(0, 30).map((passage, index) => {
                const { heading, body } = splitPassage(passage)
                return (
                  <li key={index} className="rounded-md border border-line bg-surface p-3 text-[0.8125rem]">
                    <p className="flex gap-2 font-medium">
                      <span className="font-mono text-ink-3">{index + 1}</span>
                      <span className="min-w-0 truncate">{heading ?? 'No heading'}</span>
                    </p>
                    <p className="mt-1 line-clamp-2 text-ink-2">{body}</p>
                  </li>
                )
              })}
              {passages.length > 30 && <li className="text-[0.8125rem] text-ink-3">And {passages.length - 30} more</li>}
            </ol>
          )}
        </section>
      </div>
    </Dialog>
  )
}
