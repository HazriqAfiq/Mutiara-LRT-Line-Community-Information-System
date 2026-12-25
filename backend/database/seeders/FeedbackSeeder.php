<?php

namespace Database\Seeders;

use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\FeedbackStatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FeedbackSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@demo.test')->first();
        $ahmad = User::where('email', 'user@demo.test')->first();
        $siti = User::where('email', 'siti@demo.test')->first();

        if (! $ahmad || ! $siti) {
            return;
        }

        $feedbackList = [
            [
                'reference_number' => 'FB-0001',
                'user_id' => $ahmad->id,
                'title' => 'Excessive construction noise during late hours',
                'category' => 'Construction Noise',
                'complaint_category' => 'Construction Noise',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Lebuh Farquhar, George Town',
                'description' => 'Construction noise from the George Town Station site continues beyond 10:00 PM on weeknights. The noise is severely affecting sleep for residents of the nearby apartment blocks. Pile driving sounds are particularly loud and disruptive.',
                'status' => 'in_progress',
                'created_at' => Carbon::parse('2026-10-15T09:30:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-17T14:30:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0002',
                'user_id' => $siti->id,
                'title' => 'Dust from construction site affecting nearby homes',
                'category' => 'Construction Noise',
                'complaint_category' => 'Construction Dust & Air Quality',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Jalan Penang, George Town',
                'description' => 'Heavy dust from the construction site at Jalan Penang is accumulating on parked vehicles and entering homes through windows. Residents with respiratory conditions are particularly affected. The contractor does not appear to be using dust suppression measures.',
                'status' => 'pending',
                'created_at' => Carbon::parse('2026-10-16T14:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-16T14:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0003',
                'user_id' => $ahmad->id,
                'title' => 'Inadequate pedestrian signage near Komtar construction zone',
                'category' => 'Pedestrian Safety',
                'complaint_category' => 'Pedestrian Safety',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Jalan Dr Lim Chwee Leong, Komtar, George Town',
                'description' => 'The temporary pedestrian detour signs around the Komtar construction zone are confusing and poorly lit at night. Several elderly pedestrians were seen struggling to navigate the detour. There are no handrails at the temporary ramp near the hoarding entrance.',
                'status' => 'resolved',
                'created_at' => Carbon::parse('2026-10-17T16:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-19T10:15:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0004',
                'user_id' => $siti->id,
                'title' => 'Road surface damage near construction vehicle entry point',
                'category' => 'Road Access',
                'complaint_category' => 'Road Surface & Potholes',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Gurney Drive, George Town',
                'description' => 'The road surface near the construction vehicle entry point on Gurney Drive has been severely damaged by heavy machinery. There are several large potholes which pose a risk to motorcyclists. The contractor appears to have failed to repair the road surface after vehicle movement.',
                'status' => 'pending',
                'created_at' => Carbon::parse('2026-10-18T10:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-18T10:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0005',
                'user_id' => $ahmad->id,
                'title' => 'Traffic congestion worsened due to road closure at Bayan Baru',
                'category' => 'Traffic Disruption',
                'complaint_category' => 'Traffic Disruption',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Jalan Utama, Bayan Baru',
                'description' => 'Since the partial closure of Jalan Utama, morning traffic has worsened significantly. The queue now extends past Sunway Carnival Mall. The alternative route via Jalan Tengah is too narrow to accommodate the volume of diverted traffic. I suggest deploying a traffic marshal during peak hours.',
                'status' => 'in_progress',
                'created_at' => Carbon::parse('2026-10-17T08:30:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-18T16:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0006',
                'user_id' => $siti->id,
                'title' => 'Construction workers blocking emergency vehicle access',
                'category' => 'Road Access',
                'complaint_category' => 'Road Access',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Jalan Jelutong, Jelutong',
                'description' => 'Construction equipment and material stockpiles are partially blocking the lane designated for emergency vehicle access near the Jelutong Station site. This has already caused a delay to an ambulance that was observed on 16 October 2026.',
                'status' => 'pending',
                'created_at' => Carbon::parse('2026-10-18T11:30:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-18T11:30:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0007',
                'user_id' => $ahmad->id,
                'title' => 'Business access severely restricted by construction hoarding',
                'category' => 'Business Access',
                'complaint_category' => null,
                'feedback_type' => 'business',
                'business_name' => 'Restoran Rasa Sayang Bayan Baru',
                'disruption_type' => 'Delivery & Customer Entrance Blocked',
                'location' => 'Jalan Utama, Bayan Baru',
                'description' => 'My restaurant on Jalan Utama has lost over 60 percent of customers since the hoarding was installed. Delivery trucks cannot reach our loading bay. The project team has not communicated any compensation arrangement or alternative access plan for affected businesses.',
                'status' => 'resolved',
                'created_at' => Carbon::parse('2026-10-12T09:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-15T11:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0008',
                'user_id' => $siti->id,
                'title' => 'Bright construction lighting affecting residential area',
                'category' => 'Construction Noise',
                'complaint_category' => 'Night Light Disturbance',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Gurney Drive, George Town',
                'description' => "The high-intensity floodlights installed for night construction works at Gurney Drive are directed towards the neighbouring residential block. The lights illuminate residents' bedrooms throughout the night. Can the lights be repositioned or shields installed?",
                'status' => 'pending',
                'created_at' => Carbon::parse('2026-10-19T21:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-19T21:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0009',
                'user_id' => $ahmad->id,
                'title' => 'Cracked wall in shoplot adjacent to piling works',
                'category' => 'Business Access',
                'complaint_category' => null,
                'feedback_type' => 'business',
                'business_name' => 'Penang Heritage Antiques & Crafts',
                'disruption_type' => 'Structural Wall Vibration & Cracking',
                'location' => 'Jalan Burma, George Town',
                'description' => 'Following the commencement of piling works near my commercial shoplot, a hairline crack has appeared in our showroom wall. I am concerned that the ground vibrations are causing structural damage. I request an immediate inspection by a qualified engineer.',
                'status' => 'in_progress',
                'created_at' => Carbon::parse('2026-10-19T10:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-19T10:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0010',
                'user_id' => $siti->id,
                'title' => 'Unsafe scaffolding observed at construction site boundary',
                'category' => 'Pedestrian Safety',
                'complaint_category' => 'Pedestrian Safety',
                'feedback_type' => 'complaint',
                'business_name' => null,
                'disruption_type' => null,
                'location' => 'Lebuh Farquhar, George Town',
                'description' => 'Scaffolding along the boundary of the Mutiara Line construction site on Lebuh Farquhar appears to be inadequately secured. During strong winds on 19 October, sections of the scaffolding were observed swaying. This poses a serious safety risk to pedestrians using the adjacent footpath.',
                'status' => 'pending',
                'created_at' => Carbon::parse('2026-10-20T07:45:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-20T07:45:00+08:00')->utc(),
            ],
        ];

        $feedbackByRef = [];
        foreach ($feedbackList as $item) {
            $fb = Feedback::firstOrCreate(
                ['reference_number' => $item['reference_number']],
                $item,
            );
            $feedbackByRef[$item['reference_number']] = $fb;

            if ($fb->statusHistories()->count() === 0) {
                FeedbackStatusHistory::create([
                    'feedback_id' => $fb->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'changed_by' => $fb->user_id,
                    'note' => 'Feedback ticket submitted.',
                    'changed_at' => $item['created_at'],
                ]);

                if ($item['status'] === 'in_progress') {
                    FeedbackStatusHistory::create([
                        'feedback_id' => $fb->id,
                        'from_status' => 'pending',
                        'to_status' => 'in_progress',
                        'changed_by' => $admin?->id,
                        'note' => 'Assigned for on-site liaison investigation.',
                        'changed_at' => $item['updated_at'],
                    ]);
                } elseif ($item['status'] === 'resolved') {
                    $midTime = $item['created_at']->copy()->addHours(12);
                    FeedbackStatusHistory::create([
                        'feedback_id' => $fb->id,
                        'from_status' => 'pending',
                        'to_status' => 'in_progress',
                        'changed_by' => $admin?->id,
                        'note' => 'Contractor investigation initiated.',
                        'changed_at' => $midTime,
                    ]);
                    FeedbackStatusHistory::create([
                        'feedback_id' => $fb->id,
                        'from_status' => 'in_progress',
                        'to_status' => 'resolved',
                        'changed_by' => $admin?->id,
                        'note' => 'Mitigation implemented and verified.',
                        'changed_at' => $item['updated_at'],
                    ]);
                }
            }
        }

        $responses = [
            [
                'reference_number' => 'FB-0001',
                'admin_id' => $admin?->id,
                'admin_name' => $admin?->name ?? 'Admin User',
                'message' => 'Thank you for your report. We have reviewed the construction schedule for the George Town Station site. Noise-intensive works such as pile driving are scheduled between 9:00 AM and 5:00 PM on weekdays. We have reminded the contractor to adhere strictly to approved working hours. If excessive noise continues outside approved hours, please contact our hotline at 1800-88-5678.',
                'action_taken' => 'Contractor issued formal warning to halt piling by 5:00 PM; acoustic curtains deployed.',
                'created_at' => Carbon::parse('2026-10-17T14:30:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-17T14:30:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0003',
                'admin_id' => $admin?->id,
                'admin_name' => $admin?->name ?? 'Admin User',
                'message' => 'Thank you for raising this concern about pedestrian access near Komtar. We have inspected the site and confirmed that the temporary pedestrian walkway signage requires improvement. Additional directional signs will be installed by end of this week. A safety marshal will be stationed at the crossing point during morning and evening peak hours.',
                'action_taken' => 'Installed 4 illuminated detour directional signs and stationed safety marshal at Komtar crossing.',
                'created_at' => Carbon::parse('2026-10-19T10:15:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-19T10:15:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0005',
                'admin_id' => $admin?->id,
                'admin_name' => $admin?->name ?? 'Admin User',
                'message' => 'We have received your complaint regarding traffic congestion at Jalan Utama. The traffic management plan for this section has been reviewed with the contractor. Additional traffic cones and a traffic marshal will be deployed during the morning peak period. The traffic management plan will be updated and shared with MPPP.',
                'action_taken' => 'Revised Traffic Management Plan submitted to MPPP; peak-hour traffic flagger deployed.',
                'created_at' => Carbon::parse('2026-10-18T16:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-18T16:00:00+08:00')->utc(),
            ],
            [
                'reference_number' => 'FB-0007',
                'admin_id' => $admin?->id,
                'admin_name' => $admin?->name ?? 'Admin User',
                'message' => 'Thank you for contacting us regarding access to your business premises. We have arranged for a dedicated loading and unloading bay on Jalan Tengah which will be available from 6:00 AM to 10:00 AM daily. Our on-site coordinator will contact you directly within two working days to discuss your specific access requirements.',
                'action_taken' => 'Dedicated commercial loading bay demarcated at Jalan Tengah with daily 6-10 AM priority slots.',
                'created_at' => Carbon::parse('2026-10-15T11:00:00+08:00')->utc(),
                'updated_at' => Carbon::parse('2026-10-15T11:00:00+08:00')->utc(),
            ],
        ];

        foreach ($responses as $resp) {
            $fb = $feedbackByRef[$resp['reference_number']] ?? null;
            if (! $fb) {
                continue;
            }
            unset($resp['reference_number']);
            FeedbackResponse::firstOrCreate([
                'feedback_id' => $fb->id,
                'message' => $resp['message'],
            ], array_merge($resp, ['feedback_id' => $fb->id]));
        }
    }
}
