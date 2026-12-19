@if($update->documents->isNotEmpty())
    <x-attachments style="margin-top:8px;" :documents="$update->documents" :url="fn ($doc) => route('dispositions.documents.download', [$update->letter_disposition_id, $doc])" />
@endif
