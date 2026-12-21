// HTML written by trusted administrators.
export default function Content({ html }: { html: string }) {
    return <div className="cms-content" dangerouslySetInnerHTML={{ __html: html }} />;
}
