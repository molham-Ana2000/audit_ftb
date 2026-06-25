<?php

namespace App\Http\Controllers;

use App\Models\AuditCategory;
use Illuminate\Http\Request;
use App\Models\OverallScore;
use App\Models\QuestionResult;
use App\Models\ReportCategory;

class ExportingController extends Controller
{
    public function exportAuditCategories()
    {
        $filename = 'audit_categories_' . now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'ID',
                'Audit Result ID',
                'Form ID',
                'Location ID',
                'Submitted At',
                'Category Name',
                'Score Percentage',
                'Points Earned',
                'Points Possible'
            ]);

            AuditCategory::chunk(1000, function ($auditCategories) use ($file) {
                foreach ($auditCategories as $category) {
                    fputcsv($file, [
                        $category->id,
                        $category->audit_result_id,
                        $category->form_id,
                        $category->location_id,
                        $category->submitted_at ? $category->submitted_at->format('Y-m-d H:i:s') : '',
                        $category->category_name,
                        $category->score_pct,
                        $category->points_earned,
                        $category->points_possible
                    ]);
                }
            });

            fclose($file);
        };

        // Changed from Response::stream to response()->stream
        return response()->stream($callback, 200, $headers);
    }

    public function exportOverallScores()
    {
        $filename = 'overall_scores_' . now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'ID',
                'Audit Result ID',
                'Form ID',
                'Location ID',
                'Submitted At',
                'Score Average Percentage',
                'Score Percentage'
            ]);

            OverallScore::chunk(1000, function ($overallScores) use ($file) {
                foreach ($overallScores as $score) {
                    fputcsv($file, [
                        $score->id,
                        $score->audit_result_id,
                        $score->form_id,
                        $score->location_id,
                        $score->submitted_at ? $score->submitted_at->format('Y-m-d H:i:s') : '',
                        $score->score_avg_pct,
                        $score->score_pct
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportQuestionResults()
    {
        $filename = 'question_results_' . now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'ID',
                'Audit Result ID',
                'Form ID',
                'Location ID',
                'Submitted At',
                'Question Text',
                'Answer',
                'Points Earned',
                'Points Possible'
            ]);

            QuestionResult::chunk(1000, function ($questionResults) use ($file) {
                foreach ($questionResults as $result) {
                    fputcsv($file, [
                        $result->id,
                        $result->audit_result_id,
                        $result->form_id,
                        $result->location_id,
                        $result->submitted_at ? $result->submitted_at->format('Y-m-d H:i:s') : '',
                        $result->question_text,
                        $result->answer,
                        $result->points_earned,
                        $result->points_possible
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportReportCategories()
    {
        $filename = 'report_categories_' . now()->format('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'ID',
                'Audit Result ID',
                'Form ID',
                'Location ID',
                'Submitted At',
                'Category Name',
                'Score Percentage'
            ]);

            ReportCategory::chunk(1000, function ($reportCategories) use ($file) {
                foreach ($reportCategories as $category) {
                    fputcsv($file, [
                        $category->id,
                        $category->audit_result_id,
                        $category->form_id,
                        $category->location_id,
                        $category->submitted_at ? $category->submitted_at->format('Y-m-d H:i:s') : '',
                        $category->category_name,
                        $category->score_pct
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
