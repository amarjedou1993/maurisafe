<?php

namespace Database\Seeders;

use App\Enums\Accreditation;
use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * The Maurisafe course catalogue in English and Arabic.
 *
 * Sources: the client's "Training Activities & Programs" PDF (course list,
 * accreditation) and the old maurisafe.com course pages (first aid and fire
 * safety detail). Texts marked DRAFT below were written for the new site and
 * should be checked by Maurisafe; they become editable in the phase 3 admin.
 *
 * Safe to run on the live server: it only creates or updates these six courses
 * and never touches sessions or requests.  php artisan db:seed --class=CourseCatalogSeeder
 */
class CourseCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->courses() as $i => $data) {
            $course = Course::updateOrCreate(['slug' => $data['slug']], [
                'status' => CourseStatus::Published,
                'category' => $data['category'],
                'accreditation' => $data['accreditation'],
                'duration_days' => $data['days'],
                'duration_hours' => $data['hours'] ?? null,
                'is_featured' => true,
                'sort_order' => ($i + 1) * 10,
                'published_at' => now()->subDay(),
            ]);

            foreach (['en', 'ar'] as $locale) {
                $course->translations()->updateOrCreate(['locale' => $locale], $data[$locale]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function courses(): array
    {
        return [
            // From the old maurisafe.com/basic-first-aid page.
            [
                'slug' => 'basic-first-aid-cpr-aed',
                'category' => 'first-aid',
                'accreditation' => Accreditation::Highfield,
                'days' => 1,
                'en' => [
                    'title' => 'Basic First Aid, CPR & AED',
                    'summary' => 'Interactive, instructor-led training with hands-on practice, so you can respond to workplace medical emergencies with confidence.',
                    'overview' => "This interactive first aid training combines instructor-led demonstrations with hands-on student practice. Participants receive step-by-step instruction in essential first aid techniques, building the confidence and competence to respond to workplace medical emergencies.\n\nThe course meets OSHA and other regulatory requirements for employee first aid training.",
                    'target_audience' => 'This course is ideal for all individuals, regardless of prior experience, who wish to gain or refresh life-saving first aid skills.',
                    'certification' => 'Internationally recognized first aid certificate',
                    'modules' => [
                        ['title' => 'Emergency response basics', 'description' => 'Recognizing emergencies, deciding to help, personal safety, and activating emergency medical services.'],
                        ['title' => 'Basic life support skills', 'description' => 'Airway management, rescue breathing, chest compressions, CPR and AED use.'],
                        ['title' => 'Injury and illness management', 'description' => 'Bleeding control, shock management, choking response and ongoing assessment.'],
                        ['title' => 'Patient handling and psychological aspects', 'description' => 'Moving patients safely and managing the emotional impact of giving aid.'],
                    ],
                    'practical_skills' => [
                        'CPR for cardiac arrest',
                        'Use of an AED (automated external defibrillator)',
                        'Spinal precautions and the recovery position',
                        'Use of barriers (masks, shields)',
                        'Identifying signs of serious illness or injury',
                    ],
                    'meta_title' => 'Basic First Aid, CPR & AED course in Nouakchott',
                    'meta_description' => 'One-day Highfield accredited first aid, CPR and AED course in Nouakchott. Hands-on practice for workplace emergencies, taught in French, English or Arabic.',
                ],
                'ar' => [
                    'title' => 'الإسعافات الأولية الأساسية والإنعاش القلبي الرئوي ومزيل الرجفان',
                    'summary' => 'تدريب تفاعلي يقوده مدرّب مع تطبيق عملي، لتتمكن من التعامل بثقة مع الحالات الطبية الطارئة في مكان العمل.',
                    'overview' => "يجمع هذا التدريب التفاعلي على الإسعافات الأولية بين العروض التوضيحية التي يقدمها المدرب والتطبيق العملي للمشاركين. يتلقى المشاركون شرحًا خطوة بخطوة لأهم تقنيات الإسعافات الأولية، بما يمنحهم الثقة والكفاءة للتعامل مع الحالات الطبية الطارئة في مكان العمل.\n\nتستوفي الدورة متطلبات OSHA وغيرها من المتطلبات التنظيمية لتدريب الموظفين على الإسعافات الأولية.",
                    'target_audience' => 'هذه الدورة مناسبة لجميع الأشخاص، مهما كانت خبرتهم السابقة، ممن يرغبون في اكتساب مهارات الإسعافات الأولية المنقذة للحياة أو تجديدها.',
                    'certification' => 'شهادة إسعافات أولية معترف بها دوليًا',
                    'modules' => [
                        ['title' => 'أساسيات الاستجابة للطوارئ', 'description' => 'التعرف على الحالات الطارئة، واتخاذ قرار المساعدة، والسلامة الشخصية، وطلب الخدمات الطبية الطارئة.'],
                        ['title' => 'مهارات دعم الحياة الأساسية', 'description' => 'فتح مجرى الهواء، والتنفس الاصطناعي، وضغطات الصدر، والإنعاش القلبي الرئوي، واستخدام مزيل الرجفان.'],
                        ['title' => 'التعامل مع الإصابات والأمراض', 'description' => 'السيطرة على النزيف، والتعامل مع الصدمة، والاستجابة للاختناق، والتقييم المستمر.'],
                        ['title' => 'نقل المصابين والجوانب النفسية', 'description' => 'نقل المصابين بأمان وإدارة الأثر النفسي لتقديم المساعدة.'],
                    ],
                    'practical_skills' => [
                        'الإنعاش القلبي الرئوي عند توقف القلب',
                        'استخدام مزيل الرجفان الخارجي الآلي (AED)',
                        'احتياطات العمود الفقري ووضعية الإفاقة',
                        'استخدام وسائل الحماية (الأقنعة والحواجز)',
                        'التعرف على علامات المرض أو الإصابة الخطيرة',
                    ],
                    'meta_title' => 'دورة الإسعافات الأولية والإنعاش القلبي الرئوي في نواكشوط',
                    'meta_description' => 'دورة إسعافات أولية وإنعاش قلبي رئوي واستخدام مزيل الرجفان ليوم واحد في نواكشوط، معتمدة من Highfield، مع تطبيق عملي لطوارئ مكان العمل.',
                ],
            ],

            // From the old maurisafe.com/fire-safety page ("Fire Awareness Training").
            [
                'slug' => 'basic-fire-safety-emergency-response',
                'category' => 'fire',
                'accreditation' => Accreditation::Highfield,
                'days' => 1,
                'hours' => 6,
                'en' => [
                    'title' => 'Basic Fire Safety & Emergency Response',
                    'summary' => 'Identify fire hazards, prevent workplace fires and respond safely in an emergency, including the correct use of firefighting equipment.',
                    'overview' => "A one-day (6-hour) course on identifying fire hazards, preventing fires in the workplace and responding effectively in an emergency. It is designed for workers in all sectors.\n\nThe course stresses individual responsibility, safe behaviour and the correct use of firefighting equipment.",
                    'target_audience' => 'Employees at any level, in any sector.',
                    'objectives' => [
                        'Identify common workplace fire hazards',
                        'Apply preventive measures',
                        'Demonstrate safe behaviour during a fire emergency',
                        'Use firefighting equipment correctly in an emergency',
                    ],
                    'meta_title' => 'Fire safety and emergency response course in Nouakchott',
                    'meta_description' => 'One-day fire safety course in Nouakchott: fire hazards, prevention, evacuation and safe use of extinguishers. For workers in every sector.',
                ],
                'ar' => [
                    'title' => 'السلامة من الحرائق والاستجابة للطوارئ',
                    'summary' => 'تحديد مخاطر الحريق، والوقاية من حرائق مكان العمل، والاستجابة بأمان في حالات الطوارئ، بما في ذلك الاستخدام الصحيح لمعدات الإطفاء.',
                    'overview' => "دورة ليوم واحد (6 ساعات) حول تحديد مخاطر الحريق، والوقاية من الحرائق في مكان العمل، والاستجابة الفعالة في حالات الطوارئ. وهي موجهة للعاملين في جميع القطاعات.\n\nتركز الدورة على المسؤولية الفردية والسلوك الآمن والاستخدام الصحيح لمعدات مكافحة الحريق.",
                    'target_audience' => 'الموظفون على جميع المستويات وفي جميع القطاعات.',
                    'objectives' => [
                        'تحديد مخاطر الحريق الشائعة في مكان العمل',
                        'تطبيق التدابير الوقائية',
                        'إظهار السلوك الآمن أثناء حالات الحريق',
                        'استخدام معدات مكافحة الحريق بشكل صحيح عند الطوارئ',
                    ],
                    'meta_title' => 'دورة السلامة من الحرائق والاستجابة للطوارئ في نواكشوط',
                    'meta_description' => 'دورة ليوم واحد في نواكشوط عن مخاطر الحريق والوقاية والإخلاء والاستخدام الآمن لطفايات الحريق، للعاملين في كل القطاعات.',
                ],
            ],

            // DRAFT text: only the title and accreditation come from the client's PDF.
            [
                'slug' => 'health-and-safety-awareness',
                'category' => 'safety',
                'accreditation' => Accreditation::Highfield,
                'days' => 1,
                'en' => [
                    'title' => 'Health and Safety Awareness',
                    'summary' => 'The foundations of workplace health and safety: hazards, risks, safe behaviour and everyone’s role in preventing accidents.',
                    'overview' => 'An internationally accredited introduction to health and safety at work. Participants learn to recognise common hazards, understand how risks are controlled, and play an active part in a positive safety culture on site.',
                    'target_audience' => 'New starters, frontline workers and anyone who needs a recognised grounding in workplace health and safety.',
                    'objectives' => [
                        'Explain why health and safety matters at work',
                        'Recognise common workplace hazards',
                        'Understand how risks are assessed and controlled',
                        'Know your responsibilities and how to report hazards',
                    ],
                    'meta_description' => 'Highfield accredited Health and Safety Awareness course in Nouakchott: hazards, risk control and safe behaviour for every worker.',
                ],
                'ar' => [
                    'title' => 'التوعية بالصحة والسلامة',
                    'summary' => 'أسس الصحة والسلامة في مكان العمل: المخاطر، والسلوك الآمن، ودور كل فرد في منع الحوادث.',
                    'overview' => 'مدخل معتمد دوليًا إلى الصحة والسلامة في العمل. يتعلم المشاركون التعرف على المخاطر الشائعة، وفهم كيفية السيطرة عليها، والمساهمة الفعالة في ثقافة سلامة إيجابية في الموقع.',
                    'target_audience' => 'الموظفون الجدد والعاملون في الخطوط الأمامية وكل من يحتاج إلى أساس معترف به في الصحة والسلامة المهنية.',
                    'objectives' => [
                        'شرح أهمية الصحة والسلامة في العمل',
                        'التعرف على المخاطر الشائعة في مكان العمل',
                        'فهم كيفية تقييم المخاطر والسيطرة عليها',
                        'معرفة مسؤولياتك وكيفية الإبلاغ عن المخاطر',
                    ],
                    'meta_description' => 'دورة التوعية بالصحة والسلامة المعتمدة من Highfield في نواكشوط: المخاطر والسيطرة عليها والسلوك الآمن لكل عامل.',
                ],
            ],

            // DRAFT text: only the title and accreditation come from the client's PDF.
            [
                'slug' => 'working-at-height-fall-protection',
                'category' => 'height',
                'accreditation' => Accreditation::Highfield,
                'days' => 1,
                'en' => [
                    'title' => 'Working at Height & Fall Protection',
                    'summary' => 'Plan and carry out work at height safely, choose the right access equipment and use fall protection correctly.',
                    'overview' => 'Falls from height remain one of the main causes of serious injury at work. This course covers the hierarchy of controls for work at height, safe use of ladders, scaffolds and mobile platforms, and the selection, inspection and use of personal fall protection equipment.',
                    'target_audience' => 'Workers and supervisors who work at height or plan work at height in construction, mining, energy and industrial sites.',
                    'objectives' => [
                        'Identify the hazards of working at height',
                        'Apply the hierarchy of controls to work at height',
                        'Inspect and use harnesses, lanyards and anchor points',
                        'Know what to do if a fall happens',
                    ],
                    'meta_description' => 'Highfield accredited Working at Height and Fall Protection course in Nouakchott: safe access, harness inspection and fall rescue awareness.',
                ],
                'ar' => [
                    'title' => 'العمل على المرتفعات والحماية من السقوط',
                    'summary' => 'تخطيط العمل على المرتفعات وتنفيذه بأمان، واختيار معدات الوصول المناسبة، واستخدام معدات الحماية من السقوط بشكل صحيح.',
                    'overview' => 'لا يزال السقوط من المرتفعات أحد أهم أسباب الإصابات الخطيرة في العمل. تغطي هذه الدورة تسلسل تدابير السيطرة للعمل على المرتفعات، والاستخدام الآمن للسلالم والسقالات والمنصات المتحركة، واختيار معدات الحماية الشخصية من السقوط وفحصها واستخدامها.',
                    'target_audience' => 'العاملون والمشرفون الذين يعملون على المرتفعات أو يخططون لهذا العمل في مواقع البناء والتعدين والطاقة والصناعة.',
                    'objectives' => [
                        'تحديد مخاطر العمل على المرتفعات',
                        'تطبيق تسلسل تدابير السيطرة على العمل على المرتفعات',
                        'فحص واستخدام أحزمة الأمان والحبال ونقاط التثبيت',
                        'معرفة ما يجب فعله عند وقوع السقوط',
                    ],
                    'meta_description' => 'دورة العمل على المرتفعات والحماية من السقوط المعتمدة من Highfield في نواكشوط: الوصول الآمن وفحص الأحزمة والتوعية بالإنقاذ.',
                ],
            ],

            // DRAFT text: only the title and accreditation come from the client's PDF.
            [
                'slug' => 'confined-space-entry-standby-awareness',
                'category' => 'confined-space',
                'accreditation' => Accreditation::Highfield,
                'days' => 1,
                'en' => [
                    'title' => 'Confined Space Entry & Standby Awareness',
                    'summary' => 'Recognise confined spaces, understand their hazards and the role of the standby person in safe entry.',
                    'overview' => 'Tanks, pits, vessels and sewers can hold toxic or oxygen-deficient atmospheres. This course explains how confined spaces are identified, why entry needs a permit and a safe system of work, how the atmosphere is tested, and what the standby person must do before, during and after entry.',
                    'target_audience' => 'Workers who enter confined spaces, standby attendants and supervisors who issue or control entry permits.',
                    'objectives' => [
                        'Recognise a confined space and its specific hazards',
                        'Understand permits to work and safe systems of entry',
                        'Know how gas testing and ventilation keep entrants safe',
                        'Carry out the standby role and raise the alarm correctly',
                    ],
                    'meta_description' => 'Highfield accredited Confined Space Entry and Standby Awareness course in Nouakchott: hazards, permits, gas testing and the standby role.',
                ],
                'ar' => [
                    'title' => 'الدخول إلى الأماكن المحصورة والتوعية بدور المراقب',
                    'summary' => 'التعرف على الأماكن المحصورة وفهم مخاطرها ودور الشخص المراقب في الدخول الآمن.',
                    'overview' => 'قد تحتوي الخزانات والحفر والأوعية وشبكات الصرف على أجواء سامة أو ناقصة الأكسجين. تشرح هذه الدورة كيفية تحديد الأماكن المحصورة، ولماذا يتطلب الدخول إليها تصريح عمل ونظام عمل آمنًا، وكيف يتم فحص الأجواء، وما يجب على الشخص المراقب فعله قبل الدخول وأثناءه وبعده.',
                    'target_audience' => 'العاملون الذين يدخلون الأماكن المحصورة، والمراقبون، والمشرفون الذين يصدرون تصاريح الدخول أو يتحكمون فيها.',
                    'objectives' => [
                        'التعرف على المكان المحصور ومخاطره الخاصة',
                        'فهم تصاريح العمل وأنظمة الدخول الآمن',
                        'معرفة كيف يحمي فحص الغاز والتهوية الداخلين',
                        'أداء دور المراقب وإطلاق الإنذار بشكل صحيح',
                    ],
                    'meta_description' => 'دورة الدخول إلى الأماكن المحصورة والتوعية بدور المراقب المعتمدة من Highfield في نواكشوط: المخاطر والتصاريح وفحص الغاز.',
                ],
            ],

            // DRAFT text: title, accreditation and duration from the client's courses-table screenshot.
            [
                'slug' => 'risk-assessment-permit-to-work',
                'category' => 'risk',
                'accreditation' => Accreditation::Maurisafe,
                'days' => 2,
                'en' => [
                    'title' => 'Risk Assessment & Permit-to-Work (PTW) Mastery',
                    'summary' => 'Carry out structured risk assessments and run a permit-to-work system that controls high-risk tasks on site.',
                    'overview' => 'A practical two-day course for people who assess risk and authorise high-risk work. Participants practise hazard identification and risk assessment (HIRA), job safety analysis and control matrices, then learn how a permit-to-work system is issued, monitored and closed out.',
                    'target_audience' => 'Supervisors, permit issuers and receivers, HSE officers and team leaders in high-risk operations.',
                    'objectives' => [
                        'Carry out a structured hazard identification and risk assessment',
                        'Write job safety analyses with effective controls',
                        'Issue, monitor and close permits to work',
                        'Recognise common permit-to-work failures',
                    ],
                    'meta_description' => 'Two-day Risk Assessment and Permit-to-Work course in Nouakchott: HIRA, job safety analysis and running a PTW system on site.',
                ],
                'ar' => [
                    'title' => 'إتقان تقييم المخاطر وتصاريح العمل (PTW)',
                    'summary' => 'إجراء تقييمات منظمة للمخاطر وإدارة نظام تصاريح العمل للتحكم في المهام عالية الخطورة في الموقع.',
                    'overview' => 'دورة عملية لمدة يومين للأشخاص الذين يقيّمون المخاطر ويأذنون بالأعمال عالية الخطورة. يتدرب المشاركون على تحديد المخاطر وتقييمها (HIRA) وتحليل سلامة العمل ومصفوفات السيطرة، ثم يتعلمون كيفية إصدار تصريح العمل ومتابعته وإغلاقه.',
                    'target_audience' => 'المشرفون ومصدرو التصاريح ومستلموها ومسؤولو الصحة والسلامة والبيئة وقادة الفرق في العمليات عالية الخطورة.',
                    'objectives' => [
                        'إجراء تحديد وتقييم منظم للمخاطر',
                        'كتابة تحليلات سلامة العمل مع تدابير سيطرة فعالة',
                        'إصدار تصاريح العمل ومتابعتها وإغلاقها',
                        'التعرف على الأخطاء الشائعة في أنظمة تصاريح العمل',
                    ],
                    'meta_description' => 'دورة تقييم المخاطر وتصاريح العمل لمدة يومين في نواكشوط: تحديد المخاطر وتحليل سلامة العمل وإدارة نظام التصاريح في الموقع.',
                ],
            ],
        ];
    }
}
