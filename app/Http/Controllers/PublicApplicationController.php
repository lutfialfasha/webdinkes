<?php

namespace App\Http\Controllers;

use App\Models\ApplicationDocument;
use App\Models\InternApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class PublicApplicationController extends Controller
{
    public function create(): View
    {
        return view('public.applications.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $maxFileSizeKilobytes = (int) config('intern-applications.uploads.max_file_size_kilobytes');
        $validator = Validator::make($request->all(), [
            'applicant_name' => ['required', 'string', 'max:255'],
            'applicant_email' => ['required', 'string', 'email', 'max:255'],
            'applicant_phone' => ['required', 'string', 'max:32'],
            'institution_name' => ['required', 'string', 'max:255'],
            'recommendation_document' => ['required', 'file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:'.$maxFileSizeKilobytes],
            'supporting_documents' => ['nullable', 'array'],
            'supporting_documents.*' => ['file', 'mimes:pdf,doc,docx', 'extensions:pdf,doc,docx', 'max:'.$maxFileSizeKilobytes],
        ], [
            'applicant_name.required' => 'Nama lengkap wajib diisi.',
            'applicant_name.max' => 'Nama lengkap maksimal 255 karakter.',
            'applicant_email.required' => 'Email wajib diisi.',
            'applicant_email.email' => 'Format email tidak valid.',
            'applicant_email.max' => 'Email maksimal 255 karakter.',
            'applicant_phone.required' => 'Nomor telepon wajib diisi.',
            'applicant_phone.max' => 'Nomor telepon maksimal 32 karakter.',
            'institution_name.required' => 'Nama instansi/sekolah wajib diisi.',
            'institution_name.max' => 'Nama instansi/sekolah maksimal 255 karakter.',
            'recommendation_document.required' => 'Surat Rekomendasi wajib dilampirkan.',
            'recommendation_document.file' => 'Surat Rekomendasi harus berupa file yang valid.',
            'recommendation_document.mimes' => 'Surat Rekomendasi harus berformat PDF, DOC, atau DOCX.',
            'recommendation_document.extensions' => 'Ekstensi Surat Rekomendasi harus .pdf, .doc, atau .docx.',
            'recommendation_document.max' => 'Ukuran Surat Rekomendasi melebihi batas teknis upload aplikasi.',
            'supporting_documents.array' => 'Dokumen tambahan tidak valid.',
            'supporting_documents.*.file' => 'Setiap dokumen tambahan harus berupa file yang valid.',
            'supporting_documents.*.mimes' => 'Dokumen tambahan harus berformat PDF, DOC, atau DOCX.',
            'supporting_documents.*.extensions' => 'Ekstensi dokumen tambahan harus .pdf, .doc, atau .docx.',
            'supporting_documents.*.max' => 'Ukuran salah satu dokumen tambahan melebihi batas teknis upload aplikasi.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $files = [$request->file('recommendation_document')];
            $supportingDocuments = $request->file('supporting_documents', []);

            if (is_array($supportingDocuments)) {
                $files = array_merge($files, $supportingDocuments);
            }

            $totalSizeKilobytes = 0;

            foreach ($files as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $totalSizeKilobytes += (int) ceil($file->getSize() / 1024);
                }
            }

            if ($totalSizeKilobytes > (int) config('intern-applications.uploads.max_total_size_kilobytes')) {
                $validator->errors()->add('recommendation_document', 'Total ukuran dokumen melebihi batas teknis upload aplikasi.');
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $storedPaths = [];

        try {
            DB::transaction(function () use ($validated, &$storedPaths): void {
                $application = new InternApplication;
                $application->applicant_name = $validated['applicant_name'];
                $application->applicant_email = $validated['applicant_email'];
                $application->applicant_phone = $validated['applicant_phone'];
                $application->institution_name = $validated['institution_name'];
                $application->status = config('intern-applications.codes.pending');
                $application->submitted_at = now();
                $application->save();

                $this->storeDocument(
                    $application,
                    $validated['recommendation_document'],
                    'Surat Rekomendasi',
                    $storedPaths,
                );

                foreach ($validated['supporting_documents'] ?? [] as $document) {
                    $this->storeDocument($application, $document, 'Dokumen Tambahan', $storedPaths);
                }
            });
        } catch (Throwable) {
            Storage::disk('private')->delete($storedPaths);

            return back()->withInput()->with('submission_error', 'Pendaftaran belum dapat disimpan. Silakan coba kembali nanti.');
        }

        return to_route('applications.create')->with('application_submitted', true);
    }

    /**
     * @param  array<int, string>  $storedPaths
     */
    private function storeDocument(
        InternApplication $application,
        UploadedFile $file,
        string $documentType,
        array &$storedPaths,
    ): void {
        $storagePath = $file->store('applications/'.$application->getKey(), 'private');

        if (! is_string($storagePath)) {
            throw new RuntimeException('Private document storage failed.');
        }

        $storedPaths[] = $storagePath;

        $document = new ApplicationDocument;
        $document->intern_application_id = $application->getKey();
        $document->document_type = $documentType;
        $document->storage_path = $storagePath;
        $document->original_filename = mb_substr($file->getClientOriginalName(), 0, 255);
        $document->mime_type = $file->getMimeType() ?? 'application/octet-stream';
        $document->file_size_bytes = $file->getSize();
        $document->uploaded_at = now();
        $document->save();
    }
}
