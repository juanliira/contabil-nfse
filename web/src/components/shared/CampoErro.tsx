export function CampoErro({ mensagem, id }: { mensagem?: string; id?: string }) {
  return mensagem ? (
    <p id={id} role="alert" className="text-xs text-destructive">
      {mensagem}
    </p>
  ) : null;
}
